(function () {
  'use strict';

  let tracks = [];
  let currentTrackIndex = -1;
  let player = null;
  let playerReady = false;
  let isPlaying = false;
  let isLoop = false;
  let pendingTrack = null;
  let apiLoading = false;

  function playerContainer() {
    return document.getElementById('px-music-player');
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

  function loadAndPlayTrack(track) {
    if (!track) {
      return;
    }

    const widget = playerContainer();
    if (!widget) {
      return;
    }

    widget.hidden = false;
    pendingTrack = track;

    const idx = tracks.findIndex((item) => Number(item.id) === Number(track.id));
    if (idx !== -1) {
      currentTrackIndex = idx;
    }

    updateControlsUI();

    ensureYouTubeApi(() => {
      if (!player) {
        const initVars = {
          autoplay: 1,
          controls: 0,
          rel: 0,
          modestbranding: 1,
          playsinline: 1,
        };
        if (track.kind === 'playlist') {
          initVars.listType = 'playlist';
          initVars.list = track.youtube_id;
        }

        player = new window.YT.Player('px-music-yt-frame', {
          width: '320',
          height: '180',
          videoId: track.kind === 'video' ? track.youtube_id : undefined,
          playerVars: initVars,
          events: {
            onReady: (event) => {
              playerReady = true;
              const volumeInput = widget.querySelector('[data-px-music-volume]');
              if (volumeInput) {
                event.target.setVolume(Number(volumeInput.value || 70));
              }
              if (pendingTrack) {
                playLoaded(pendingTrack);
              }
            },
            onStateChange: (event) => {
              const YTS = window.YT?.PlayerState;
              if (!YTS) {
                return;
              }
              if (event.data === YTS.PLAYING) {
                isPlaying = true;
                updateControlsUI();
              } else if (event.data === YTS.PAUSED) {
                isPlaying = false;
                updateControlsUI();
              } else if (event.data === YTS.ENDED) {
                isPlaying = false;
                if (isLoop) {
                  const cur = tracks[currentTrackIndex] || pendingTrack;
                  if (cur) {
                    playLoaded(cur);
                    return;
                  }
                }
                playNextTrack();
              }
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

    if (track.kind === 'playlist') {
      player.loadPlaylist({
        list: track.youtube_id,
        listType: 'playlist',
        index: 0,
      });
    } else {
      player.loadVideoById(track.youtube_id);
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
      widget.classList.toggle('is-collapsed');
      updateControlsUI();
    });

    closeBtn?.addEventListener('click', () => {
      if (player && playerReady && typeof player.stopVideo === 'function') {
        player.stopVideo();
      }
      isPlaying = false;
      pendingTrack = null;
      widget.hidden = true;
      updateControlsUI();
    });
  }

  function bindPageTrackButtons() {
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
    bindGlobalPlayerControls();
    bindPageTrackButtons();
    refreshTracksList();
    updateControlsUI();
  }

  document.addEventListener('DOMContentLoaded', bootMusic);
  document.addEventListener('turbo:load', bootMusic);
})();
