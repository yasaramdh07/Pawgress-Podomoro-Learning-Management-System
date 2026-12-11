(function () {
  'use strict';

  let tracks = [];
  let currentTrackIndex = -1;
  let player = null;
  let playerReady = false;
  let isPlaying = false;
  let isLoop = false;
  let pendingTrack = null;
  let initialPlayerTrack = null;
  let apiLoading = false;

  function playerContainer() {
    return document.getElementById('px-music-player');
  }

  function trackExternalUrl(track) {
    if (!track || !track.youtube_id) {
      return 'https://www.youtube.com/';
    }
    if (track.kind === 'playlist') {
      return 'https://www.youtube.com/playlist?list=' + encodeURIComponent(track.youtube_id);
    }
    return 'https://www.youtube.com/watch?v=' + encodeURIComponent(track.youtube_id);
  }

  function setStatus(message, track, isError) {
    const widget = playerContainer();
    const statusEl = widget?.querySelector('[data-px-music-status]');
    if (!statusEl) {
      return;
    }

    statusEl.textContent = '';
    statusEl.classList.toggle('is-error', Boolean(isError));

    if (!message) {
      statusEl.hidden = true;
      return;
    }

    const span = document.createElement('span');
    span.textContent = message;
    statusEl.appendChild(span);

    if (isError && track && track.youtube_id) {
      const link = document.createElement('a');
      link.href = trackExternalUrl(track);
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.className = 'px-music-status__link';
      link.textContent = 'Buka di YouTube';
      statusEl.appendChild(document.createTextNode(' '));
      statusEl.appendChild(link);
    }

    statusEl.hidden = false;
  }

  function updateControlsUI() {
    const widget = playerContainer();
    if (!widget) {
      return;
    }

    const titleEl = widget.querySelector('[data-px-music-title]');
    const playPauseBtn = widget.querySelector('[data-px-music-playpause]');
    const loopBtn = widget.querySelector('[data-px-music-loop]');
    const collapseBtn = widget.querySelector('[data-px-music-collapse]');

    const active = tracks[currentTrackIndex] || pendingTrack;
    if (titleEl && active) {
      titleEl.textContent = active.title || 'Pemutar Musik';
    }

    if (playPauseBtn) {
      playPauseBtn.textContent = isPlaying ? 'Jeda' : 'Putar';
    }

    if (loopBtn) {
      loopBtn.classList.toggle('is-active', isLoop);
      loopBtn.setAttribute('aria-pressed', isLoop ? 'true' : 'false');
    }

    if (collapseBtn) {
      const collapsed = widget.classList.contains('is-collapsed');
      collapseBtn.textContent = collapsed ? 'Buka' : 'Lipat';
      collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    document.querySelectorAll('[data-px-music-row]').forEach((row) => {
      const rowId = Number(row.dataset.trackId);
      row.classList.toggle('px-music-row--playing', Boolean(active && Number(active.id) === rowId));
    });
  }

  function ensureYouTubeApi(callback) {
    if (window.YT && typeof window.YT.Player === 'function') {
      callback();
      return;
    }

    const prevReady = window.onYouTubeIframeAPIReady;
    window.onYouTubeIframeAPIReady = function () {
      if (typeof prevReady === 'function') {
        prevReady();
      }
      callback();
    };

    if (apiLoading) {
      return;
    }
    apiLoading = true;

    const tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    tag.async = true;
    document.head.appendChild(tag);
  }

  function formatErrorMessage(code) {
    switch (Number(code)) {
      case 101:
      case 150:
        return 'Pemilik video menonaktifkan putar di luar YouTube.';
      case 100:
        return 'Video atau playlist tidak ditemukan / privat.';
      case 2:
        return 'ID video atau playlist YouTube tidak valid.';
      default:
        return 'Video gagal dimuat. Coba klik tombol Putar di layar video atau buka langsung.';
    }
  }

  function ensureLivePlayerInstance() {
    if (!player) {
      return;
    }
    const iframe = typeof player.getIframe === 'function' ? player.getIframe() : null;
    if (!iframe || !document.body.contains(iframe)) {
      player = null;
      playerReady = false;
      isPlaying = false;
      initialPlayerTrack = null;
    }
  }

  function loadAndPlayTrack(track) {
    ensureLivePlayerInstance();
    if (!track) {
      return;
    }

    const widget = playerContainer();
    if (!widget) {
      return;
    }

    const wasHidden = widget.hidden;
    widget.hidden = false;
    if (wasHidden && window.innerWidth < 768 && !widget.dataset.pxUserCollapsed) {
      widget.classList.add('is-collapsed');
    }
    if (window.PawgressOverlay) {
      window.PawgressOverlay.clamp(widget);
      window.PawgressOverlay.syncStack?.();
    }

    pendingTrack = track;
    setStatus('Memuat pemutar...', track, false);

    const idx = tracks.findIndex((item) => Number(item.id) === Number(track.id));
    if (idx !== -1) {
      currentTrackIndex = idx;
    }

    updateControlsUI();

    ensureYouTubeApi(() => {
      if (!player) {
        initialPlayerTrack = track;
        const initVars = {
          autoplay: 1,
          controls: 1,
          enablejsapi: 1,
          rel: 0,
          modestbranding: 1,
          playsinline: 1,
        };
        if (window.location && window.location.origin && window.location.origin !== 'null') {
          initVars.origin = window.location.origin;
        }
        if (track.kind === 'playlist') {
          initVars.listType = 'playlist';
          initVars.list = track.youtube_id;
        }

        player = new window.YT.Player('px-music-yt-frame', {
          host: 'https://www.youtube.com',
          width: '100%',
          height: '100%',
          videoId: track.kind === 'video' ? track.youtube_id : undefined,
          playerVars: initVars,
          events: {
            onReady: (event) => {
              playerReady = true;
              const volumeInput = widget.querySelector('[data-px-music-volume]');
              if (volumeInput && typeof event.target.setVolume === 'function') {
                event.target.setVolume(Number(volumeInput.value || 70));
              }
              if (typeof event.target.unMute === 'function') {
                event.target.unMute();
              }

              const target = pendingTrack;
              if (!target) {
                return;
              }

              // Avoid double-loading the video/playlist that YT.Player was just initialized with
              if (
                initialPlayerTrack &&
                Number(initialPlayerTrack.id) === Number(target.id) &&
                initialPlayerTrack.youtube_id === target.youtube_id
              ) {
                if (typeof event.target.playVideo === 'function') {
                  event.target.playVideo();
                }
                setStatus('', target, false);
                isPlaying = true;
                updateControlsUI();
                return;
              }

              playLoaded(target);
            },
            onStateChange: (event) => {
              const YTS = window.YT?.PlayerState;
              if (!YTS) {
                return;
              }
              const active = tracks[currentTrackIndex] || pendingTrack;
              if (event.data === YTS.PLAYING) {
                isPlaying = true;
                setStatus('', active, false);
                updateControlsUI();
              } else if (event.data === YTS.BUFFERING) {
                setStatus('Memuat...', active, false);
              } else if (event.data === YTS.PAUSED) {
                isPlaying = false;
                setStatus('', active, false);
                updateControlsUI();
              } else if (event.data === YTS.ENDED) {
                isPlaying = false;
                if (isLoop) {
                  if (active) {
                    playLoaded(active);
                    return;
                  }
                }
                playNextTrack();
              }
            },
            onError: (event) => {
              isPlaying = false;
              const active = tracks[currentTrackIndex] || pendingTrack;
              setStatus(formatErrorMessage(event.data), active, true);
              updateControlsUI();
            },
          },
        });
        return;
      }

      if (playerReady) {
        playLoaded(track);
      }
    });
  }

  function playLoaded(track) {
    if (!player || !playerReady || !track) {
      return;
    }

    setStatus('Memuat...', track, false);
    if (track.kind === 'playlist') {
      player.loadPlaylist({
        list: track.youtube_id,
        listType: 'playlist',
        index: 0,
      });
    } else {
      player.loadVideoById(track.youtube_id);
    }
    if (typeof player.playVideo === 'function') {
      player.playVideo();
    }
    isPlaying = true;
    updateControlsUI();
  }

  function playNextTrack() {
    const active = tracks[currentTrackIndex] || pendingTrack;
    if (active && active.kind === 'playlist' && player && playerReady && tracks.length <= 1) {
      if (typeof player.nextVideo === 'function') {
        player.nextVideo();
        return;
      }
    }

    if (tracks.length === 0) {
      updateControlsUI();
      return;
    }

    currentTrackIndex = (currentTrackIndex + 1) % tracks.length;
    loadAndPlayTrack(tracks[currentTrackIndex]);
  }

  async function refreshTracksList() {
    const widget = playerContainer();
    const url = widget?.dataset.tracksUrl;
    if (!url) {
      return;
    }

    try {
      const response = await fetch(url, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      if (!response.ok) {
        return;
      }
      const data = await response.json();
      if (Array.isArray(data.tracks)) {
        tracks = data.tracks;
        if (pendingTrack) {
          const found = tracks.findIndex((item) => Number(item.id) === Number(pendingTrack.id));
          if (found !== -1) {
            currentTrackIndex = found;
          }
        }
        updateControlsUI();
      }
    } catch (_err) {
      // ignore offline track refresh
    }
  }

  function bindGlobalPlayerControls() {
    const widget = playerContainer();
    if (!widget || widget.dataset.pxInit === '1') {
      return;
    }
    widget.dataset.pxInit = '1';

    const playPauseBtn = widget.querySelector('[data-px-music-playpause]');
    const nextBtn = widget.querySelector('[data-px-music-next]');
    const loopBtn = widget.querySelector('[data-px-music-loop]');
    const volumeInput = widget.querySelector('[data-px-music-volume]');
    const collapseBtn = widget.querySelector('[data-px-music-collapse]');
    const dockBtn = widget.querySelector('[data-px-overlay-dock]');
    const closeBtn = widget.querySelector('[data-px-music-close]');

    playPauseBtn?.addEventListener('click', () => {
      if (!player || !playerReady) {
        if (tracks.length > 0) {
          loadAndPlayTrack(tracks[Math.max(0, currentTrackIndex)]);
        }
        return;
      }

      if (isPlaying) {
        player.pauseVideo();
      } else {
        player.playVideo();
      }
    });

    nextBtn?.addEventListener('click', () => {
      playNextTrack();
    });

    loopBtn?.addEventListener('click', () => {
      isLoop = !isLoop;
      if (player && playerReady && typeof player.setLoop === 'function') {
        player.setLoop(isLoop);
      }
      updateControlsUI();
    });

    volumeInput?.addEventListener('input', () => {
      if (player && playerReady && typeof player.setVolume === 'function') {
        player.setVolume(Number(volumeInput.value));
      }
    });

    collapseBtn?.addEventListener('click', () => {
      widget.dataset.pxUserCollapsed = '1';
      widget.classList.toggle('is-collapsed');
      updateControlsUI();
      if (window.PawgressOverlay) {
        window.PawgressOverlay.clamp(widget);
        window.PawgressOverlay.syncStack?.();
      }
    });

    dockBtn?.addEventListener('click', () => {
      window.PawgressOverlay?.reset(widget);
    });

    closeBtn?.addEventListener('click', () => {
      if (player && playerReady && typeof player.stopVideo === 'function') {
        player.stopVideo();
      }
      isPlaying = false;
      pendingTrack = null;
      setStatus('', null, false);
      widget.hidden = true;
      updateControlsUI();
      window.PawgressOverlay?.syncStack?.();
    });
  }

  function bindPageTrackButtons() {
    const page = document.querySelector('[data-px-music-page]');
    if (page) {
      // Preload YouTube IFrame script passively (does not create iframe or autoplay) so click gesture is instant
      ensureYouTubeApi(() => {});
    }

    document.querySelectorAll('[data-px-music-play-track]').forEach((btn) => {
      if (btn.dataset.pxInit === '1') {
        return;
      }
      btn.dataset.pxInit = '1';

      btn.addEventListener('click', () => {
        const track = {
          id: Number(btn.dataset.trackId),
          title: btn.dataset.trackTitle || 'Musik YouTube',
          youtube_id: btn.dataset.trackYtId || '',
          kind: btn.dataset.trackKind || 'video',
        };
        loadAndPlayTrack(track);
      });
    });
  }

  function bootMusic() {
    ensureLivePlayerInstance();
    bindGlobalPlayerControls();
    bindPageTrackButtons();
    refreshTracksList();
    updateControlsUI();
  }

  document.addEventListener('DOMContentLoaded', bootMusic);
  document.addEventListener('turbo:load', bootMusic);
})();
