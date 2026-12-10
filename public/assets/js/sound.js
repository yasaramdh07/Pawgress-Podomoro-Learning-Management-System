(function () {
  'use strict';

  const STORAGE_KEY = 'pawgress_sound';
  let audioCtx = null;

  function isEnabled() {
    try {
      return window.localStorage.getItem(STORAGE_KEY) !== '0';
    } catch (_e) {
      return true;
    }
  }

  function setEnabled(enabled) {
    try {
      window.localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
    } catch (_e) {
      // ignore storage restrictions
    }
  }

  function getContext() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) {
      return null;
    }
    if (!audioCtx) {
      audioCtx = new AudioContextClass();
    }
    if (audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  function playSequence(notes) {
    if (!isEnabled()) {
      return;
    }

    const ctx = getContext();
    if (!ctx) {
      return;
    }

    let offset = ctx.currentTime;
    notes.forEach(([freq, durationMs]) => {
      const durationSec = durationMs / 1000;
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();

      osc.type = 'square';
      osc.frequency.setValueAtTime(freq, offset);

      gain.gain.setValueAtTime(0.05, offset);
      gain.gain.exponentialRampToValueAtTime(0.001, offset + durationSec);

      osc.connect(gain);
      gain.connect(ctx.destination);

      osc.start(offset);
      osc.stop(offset + durationSec);

      offset += durationSec;
    });
  }

  window.PawgressSound = {
    isEnabled,
    setEnabled,
    start() {
      playSequence([[660, 80]]);
    },
    phase() {
      playSequence([
        [880, 90],
        [660, 90],
        [880, 90],
      ]);
    },
    coin() {
      playSequence([
        [988, 70],
        [1319, 70],
      ]);
    },
    levelUp() {
      playSequence([
        [523, 80],
        [659, 80],
        [784, 80],
        [1047, 80],
      ]);
    },
    gameDrop() {
      playSequence([
        [220, 45],
        [140, 45],
      ]);
    },
    gamePerfect(streak) {
      const step = Math.min(8, Math.max(1, Number(streak) || 1)) - 1;
      const base = Math.round(523 * Math.pow(2, step / 12));
      playSequence([
        [base, 65],
        [Math.round(base * 1.25), 85],
      ]);
    },
    gameOver() {
      playSequence([
        [392, 95],
        [311, 95],
        [233, 140],
      ]);
    },
  };
})();
