(function () {
  'use strict';

  const THREE_CDN_URL = 'https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.min.js';

  const WABUL_COLORS = {
    K: '#1a0f30',
    W: '#c9a7ff',
    P: '#ff6ec7',
    G: '#ffe66d',
    T: '#8be9fd',
  };

  const WABUL_BASE = [
    '................',
    '..KK........KK..',
    '.KPPK......KPPK.',
    '.KPWWK....KWWPK.',
    '.KWWWWKKKKWWWWK.',
    '.KWWWWWWWWWWWWK.',
    '.KWWWWWWWWWWWWK.',
    '.KWWWWWWWWWWWWK.',
    '.KWPPWWWWWWPPWK.',
    '.KWWWWWPPWWWWWK.',
    '.KWWWWWWWWWWWWK.',
    '.KWWWWWWWWWWWWK.',
    '..KWWWWWWWWWWK..',
    '...KKKKKKKKKK...',
    '................',
    '................',
  ];

  const WABUL_MOODS = {
    happy: [
      [6, [4, 11], 'K'],
      [7, [3, 5, 10, 12], 'K'],
      [10, [6, 9], 'K'],
      [11, [7, 8], 'K'],
    ],
    excited: [
      [6, [4, 11], 'K'],
      [7, [4, 11], 'K'],
      [10, [6, 7, 8, 9], 'K'],
      [11, [7, 8], 'K'],
      [5, [0, 15], 'G'],
      [2, [7, 8], 'G'],
    ],
    sad: [
      [6, [4, 11], 'K'],
      [7, [4, 11], 'K'],
      [8, [4], 'T'],
      [10, [7, 8], 'K'],
      [11, [6, 9], 'K'],
    ],
  };

  let cachedThree = null;
  let activeSession = null;

  const prefersReducedMotion = () =>
    Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function supportsWebGL() {
    try {
      const probe = document.createElement('canvas');
      return Boolean(probe.getContext('webgl2') || probe.getContext('webgl') || probe.getContext('experimental-webgl'));
    } catch (_e) {
      return false;
    }
  }

  async function loadThree() {
    if (cachedThree) {
      return cachedThree;
    }
    const mod = await import(THREE_CDN_URL);
    cachedThree = mod;
    return mod;
  }

  function buildMoodGrid(mood) {
    const grid = WABUL_BASE.map((row) => row.split(''));
    const overlay = WABUL_MOODS[mood] || WABUL_MOODS.happy;
    overlay.forEach(([row, cols, ch]) => {
      cols.forEach((col) => {
        if (grid[row] && grid[row][col] !== undefined) {
          grid[row][col] = ch;
        }
      });
    });
    return grid;
  }

  function createWabulVoxelMesh(THREE, initialMood) {
    const voxelSize = 0.1;
    const depthLayers = 3;
    const maxInstances = 16 * 16 * depthLayers;
    const geometry = new THREE.BoxGeometry(voxelSize, voxelSize, voxelSize);
    const material = new THREE.MeshLambertMaterial({ color: 0xffffff });
    const mesh = new THREE.InstancedMesh(geometry, material, maxInstances);
    mesh.instanceMatrix.setUsage(THREE.DynamicDrawUsage);

    const dummy = new THREE.Object3D();
    const colorHelper = new THREE.Color();

    function applyMood(mood) {
      const grid = buildMoodGrid(mood);
      const baseGrid = WABUL_BASE;
      let idx = 0;

      for (let zLayer = -1; zLayer <= 1; zLayer += 1) {
        const isFront = zLayer === 1;
        for (let row = 0; row < 16; row += 1) {
          for (let col = 0; col < 16; col += 1) {
            const ch = isFront ? grid[row][col] : baseGrid[row][col];
            const sparkleOverride = zLayer === 0 && mood === 'excited' && grid[row][col] === 'G' ? 'G' : ch;
            const resolvedChar = isFront ? ch : sparkleOverride;

            if (!resolvedChar || resolvedChar === '.') {
              continue;
            }

            const hex = WABUL_COLORS[resolvedChar];
            if (!hex) {
              continue;
            }

            const x = (col - 7.5) * voxelSize;
            const y = (13 - row) * voxelSize + voxelSize * 0.5;
            const z = zLayer * voxelSize;

            dummy.position.set(x, y, z);
            dummy.scale.set(1, 1, 1);
            dummy.updateMatrix();
            mesh.setMatrixAt(idx, dummy.matrix);

            colorHelper.set(hex);
            mesh.setColorAt(idx, colorHelper);
            idx += 1;
          }
        }
      }

      mesh.count = idx;
      mesh.instanceMatrix.needsUpdate = true;
      if (mesh.instanceColor) {
        mesh.instanceColor.needsUpdate = true;
      }
    }

    applyMood(initialMood || 'happy');

    const group = new THREE.Group();
    mesh.rotation.y = Math.PI / 4;
    group.add(mesh);

    return {
      group,
      applyMood,
    };
  }

  function createBlockMesh(THREE, blockData, transparent) {
    const Rules = window.TumpukWabulRules;
    const height = Rules ? Rules.BLOCK_HEIGHT : 0.55;
    const geometry = new THREE.BoxGeometry(blockData.width, height, blockData.depth);
    const material = new THREE.MeshLambertMaterial({
      color: new THREE.Color(blockData.color),
      transparent: Boolean(transparent),
      opacity: 1,
    });
    const mesh = new THREE.Mesh(geometry, material);
    mesh.position.set(blockData.x, blockData.y, blockData.z);
    return mesh;
  }

  function disposeObjectTree(object3d) {
    if (!object3d) {
      return;
    }
    object3d.traverse((node) => {
      if (node.geometry && typeof node.geometry.dispose === 'function') {
        node.geometry.dispose();
      }
      if (node.material) {
        const mats = Array.isArray(node.material) ? node.material : [node.material];
        mats.forEach((mat) => {
          if (mat && typeof mat.dispose === 'function') {
            mat.dispose();
          }
        });
      }
    });
  }

  function destroyActiveSession() {
    if (!activeSession) {
      return;
    }
    const session = activeSession;
    activeSession = null;
    session.destroyed = true;

    if (session.rafId !== null) {
      cancelAnimationFrame(session.rafId);
      session.rafId = null;
    }

    session.cleanups.forEach((fn) => {
      try {
        fn();
      } catch (_e) {
        // ignore cleanup errors
      }
    });
    session.cleanups.length = 0;

    if (session.scene) {
      disposeObjectTree(session.scene);
    }
    if (session.renderer) {
      try {
        session.renderer.dispose();
      } catch (_e) {
        // ignore WebGL dispose errors
      }
    }
  }

  async function initGamePage() {
    const root = document.querySelector('[data-px-tumpuk-wabul]');
    if (!root) {
      destroyActiveSession();
      return;
    }

    if (activeSession && activeSession.root === root && !activeSession.destroyed) {
      return;
    }

    destroyActiveSession();

    const Rules = window.TumpukWabulRules;
    const canvas = root.querySelector('[data-px-game-canvas]');
    const stageEl = root.querySelector('[data-px-game-stage]');
    const loadingEl = root.querySelector('[data-px-game-loading]');
    const errorEl = root.querySelector('[data-px-game-error]');
    const noWebglEl = root.querySelector('[data-px-game-no-webgl]');
    const retryBtn = root.querySelector('[data-px-game-retry]');
    const dropBtn = root.querySelector('[data-px-game-drop]');
    const scoreEl = root.querySelector('[data-px-game-score]');
    const bestEl = root.querySelector('[data-px-game-best]');
    const calloutEl = root.querySelector('[data-px-game-callout]');
    const announceEl = root.querySelector('[data-px-game-announce]');
    const gameOverEl = root.querySelector('[data-px-game-over]');
    const gameOverTextEl = root.querySelector('[data-px-gameover-text]');
    const gameOverMetaEl = root.querySelector('[data-px-gameover-meta]');
    const gameOverMoodHappy = root.querySelector('[data-px-gameover-mood="excited"]');
    const gameOverMoodSad = root.querySelector('[data-px-gameover-mood="sad"]');
    const restartBtn = root.querySelector('[data-px-game-restart]');

    if (!canvas || !stageEl || !Rules) {
      return;
    }

    const session = {
      root,
      destroyed: false,
      rafId: null,
      scene: null,
      renderer: null,
      cleanups: [],
    };
    activeSession = session;

    const showLoading = (visible) => {
      if (loadingEl) {
        loadingEl.hidden = !visible;
      }
    };

    const showError = (visible) => {
      if (errorEl) {
        errorEl.hidden = !visible;
      }
    };

    const showNoWebgl = (visible) => {
      if (noWebglEl) {
        noWebglEl.hidden = !visible;
      }
      if (dropBtn) {
        dropBtn.disabled = visible;
      }
    };

    if (!supportsWebGL()) {
      showLoading(false);
      showError(false);
      showNoWebgl(true);
      return;
    }

    if (retryBtn) {
      const onRetry = () => {
        showError(false);
        showLoading(true);
        destroyActiveSession();
        initGamePage();
      };
      retryBtn.addEventListener('click', onRetry);
      session.cleanups.push(() => retryBtn.removeEventListener('click', onRetry));
    }

    showLoading(true);
    showError(false);
    showNoWebgl(false);

    let THREE;
    try {
      THREE = await loadThree();
    } catch (_err) {
      if (!session.destroyed) {
        showLoading(false);
        showError(true);
        if (dropBtn) {
          dropBtn.disabled = true;
        }
      }
      return;
    }

    if (session.destroyed || !document.body.contains(root)) {
      return;
    }

    showLoading(false);
    if (dropBtn) {
      dropBtn.disabled = false;
    }

    let renderer;
    try {
      renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: false,
        alpha: false,
        powerPreference: 'low-power',
      });
    } catch (_err) {
      showNoWebgl(true);
      return;
    }

    renderer.setPixelRatio(1);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.setClearColor(0x1a0f30, 1);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x1a0f30);

    const ambientLight = new THREE.AmbientLight(0xffffff, 0.72);
    const dirLight = new THREE.DirectionalLight(0xfff6ff, 0.8);
    dirLight.position.set(8, 16, 10);
    scene.add(ambientLight, dirLight);

    const frustumSize = 10.6;
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 120);
    const baseCamOffset = { x: 10, y: 10.5, z: 10 };

    session.scene = scene;
    session.renderer = renderer;

    let bestScore = Math.max(0, Number(root.dataset.bestScore || 0));
    const scoreUrl = root.dataset.scoreUrl || '';

    let state = null;
    let towerGroup = null;
    let movingMesh = null;
    let fallingPieces = [];
    let flashEffect = null;
    let cameraYTarget = 0;
    let cameraYCurrent = 0;
    let shakeTime = 0;
    let wabul = null;
    let calloutTimeout = null;
    let submittingScore = false;
    let qualityReduced = false;

    function syncRendererSize() {
      if (session.destroyed) {
        return;
      }
      const rect = stageEl.getBoundingClientRect();
      const displayW = Math.max(240, rect.width || 320);
      const displayH = Math.max(240, rect.height || 360);
      const aspect = displayW / displayH;

      const maxWidth = qualityReduced ? 220 : 340;
      const minWidth = qualityReduced ? 200 : 270;
      const internalW = Math.round(Math.min(maxWidth, Math.max(minWidth, displayW * (qualityReduced ? 0.65 : 0.85))));
      const internalH = Math.max(180, Math.round(internalW / aspect));

      renderer.setSize(internalW, internalH, false);

      camera.left = (-frustumSize * aspect) / 2;
      camera.right = (frustumSize * aspect) / 2;
      camera.top = frustumSize / 2;
      camera.bottom = -frustumSize / 2;
      camera.updateProjectionMatrix();
    }

    function showCallout(text, variant) {
      if (!calloutEl) {
        return;
      }
      if (calloutTimeout) {
        clearTimeout(calloutTimeout);
      }
      calloutEl.textContent = text;
      calloutEl.className = 'px-badge ' + (variant === 'gold' ? 'px-badge--new' : 'px-badge--done');
      calloutEl.hidden = false;
      calloutTimeout = window.setTimeout(() => {
        calloutEl.hidden = true;
      }, 1100);
    }

    function updateHudScore(score) {
      if (scoreEl) {
        scoreEl.textContent = String(score);
      }
      if (bestEl) {
        bestEl.textContent = String(bestScore);
      }
    }

    function hideGameOverDialog() {
      if (gameOverEl) {
        gameOverEl.hidden = true;
      }
    }

    function showGameOverDialog(score, isNewRecord, saveStatusText) {
      if (!gameOverEl) {
        return;
      }
      if (gameOverTextEl) {
        gameOverTextEl.textContent = isNewRecord
          ? `Rekor baru! ${score} lantai.`
          : `Menara roboh di ${score} lantai.`;
      }
      if (gameOverMetaEl) {
        gameOverMetaEl.textContent = saveStatusText || '';
      }
      if (gameOverMoodHappy && gameOverMoodSad) {
        gameOverMoodHappy.hidden = !isNewRecord;
        gameOverMoodSad.hidden = isNewRecord;
      }
      gameOverEl.hidden = false;
      if (restartBtn) {
        restartBtn.focus();
      }
    }

    async function persistGameOverScore(score) {
      if (!scoreUrl || submittingScore) {
        return;
      }
      submittingScore = true;
      try {
        const res = await fetch(scoreUrl, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({
            game: 'tumpuk-wabul',
            score,
          }),
        });

        if (!res.ok) {
          if (!session.destroyed && gameOverMetaEl) {
            gameOverMetaEl.textContent = 'Skor belum tersimpan. Coba cek koneksi.';
          }
          return;
        }

        const data = await res.json();
        if (session.destroyed) {
          return;
        }

        if (typeof data.best === 'number') {
          bestScore = data.best;
          root.dataset.bestScore = String(bestScore);
          updateHudScore(score);
        }

        const isNewRecord = Boolean(data.is_new_record);
        if (wabul) {
          wabul.applyMood(isNewRecord ? 'excited' : 'sad');
        }
        showGameOverDialog(
          score,
          isNewRecord,
          isNewRecord ? `Rekor terbaikmu kini ${bestScore} lantai!` : `Rekor terbaikmu: ${bestScore} lantai.`
        );

        if (announceEl) {
          announceEl.textContent = isNewRecord
            ? `Permainan selesai. Rekor baru ${score} lantai!`
            : `Permainan selesai. Skor ${score} lantai.`;
        }
      } catch (_err) {
        if (!session.destroyed && gameOverMetaEl) {
          gameOverMetaEl.textContent = 'Skor belum tersimpan. Cek koneksi lalu main lagi.';
        }
      } finally {
        submittingScore = false;
      }
    }

    function resetGame() {
      if (towerGroup) {
        scene.remove(towerGroup);
        disposeObjectTree(towerGroup);
      }
      if (movingMesh) {
        scene.remove(movingMesh);
        disposeObjectTree(movingMesh);
        movingMesh = null;
      }
      fallingPieces.forEach((piece) => {
        scene.remove(piece.mesh);
        disposeObjectTree(piece.mesh);
      });
      fallingPieces = [];

      if (flashEffect) {
        scene.remove(flashEffect.mesh);
        disposeObjectTree(flashEffect.mesh);
        flashEffect = null;
      }

      if (wabul) {
        scene.remove(wabul.group);
        disposeObjectTree(wabul.group);
      }

      state = Rules.createInitialState();
      towerGroup = new THREE.Group();
      scene.add(towerGroup);

      const baseBlock = state.stack[0];
      const baseMesh = createBlockMesh(THREE, baseBlock, false);
      towerGroup.add(baseMesh);

      movingMesh = createBlockMesh(THREE, state.moving, false);
      scene.add(movingMesh);

      wabul = createWabulVoxelMesh(THREE, 'happy');
      wabul.group.position.set(baseBlock.x, baseBlock.y + Rules.BLOCK_HEIGHT * 0.5, baseBlock.z);
      scene.add(wabul.group);

      cameraYTarget = 2.0;
      cameraYCurrent = 2.0;
      shakeTime = 0;
      hideGameOverDialog();
      if (calloutEl) {
        calloutEl.hidden = true;
      }
      if (dropBtn) {
        dropBtn.disabled = false;
      }
      updateHudScore(0);
      if (announceEl) {
        announceEl.textContent = 'Permainan baru dimulai. Skor 0.';
      }
    }

    function handleDrop() {
      if (!state || state.gameOver || session.destroyed) {
        return;
      }

      const result = Rules.evaluateDrop(state);
      state = result.state;

      if (movingMesh) {
        scene.remove(movingMesh);
        disposeObjectTree(movingMesh);
        movingMesh = null;
      }

      if (result.fallen) {
        const fallenMesh = createBlockMesh(THREE, result.fallen, true);
        scene.add(fallenMesh);
        fallingPieces.push({
          mesh: fallenMesh,
          vy: -0.5,
          age: 0,
          rotSpeedX: (Math.random() - 0.5) * 3.5,
          rotSpeedZ: (Math.random() - 0.5) * 3.5,
        });
      }

      if (result.outcome === 'gameover') {
        if (window.PawgressSound) {
          window.PawgressSound.gameOver();
        }
        if (!prefersReducedMotion()) {
          shakeTime = 0.25;
        }
        if (dropBtn) {
          dropBtn.disabled = true;
        }
        const optimisticRecord = state.score > bestScore && state.score > 0;
        if (wabul) {
          wabul.applyMood(optimisticRecord ? 'excited' : 'sad');
        }
        showGameOverDialog(state.score, optimisticRecord, 'Menyimpan skor...');
        persistGameOverScore(state.score);
        return;
      }

      const placedMesh = createBlockMesh(THREE, result.placed, false);
      towerGroup.add(placedMesh);

      if (wabul) {
        wabul.group.position.set(
          result.placed.x,
          result.placed.y + Rules.BLOCK_HEIGHT * 0.5,
          result.placed.z
        );
        if (state.score > bestScore && bestScore > 0) {
          wabul.applyMood('excited');
        }
      }

      if (result.isPerfect) {
        if (window.PawgressSound) {
          window.PawgressSound.gamePerfect(result.perfectStreak);
        }
        showCallout(result.widened ? 'Melebar!' : 'Sempurna!', 'gold');

        if (!prefersReducedMotion()) {
          if (flashEffect) {
            scene.remove(flashEffect.mesh);
            disposeObjectTree(flashEffect.mesh);
          }
          const flashGeo = new THREE.BoxGeometry(
            result.placed.width + 0.14,
            Rules.BLOCK_HEIGHT + 0.05,
            result.placed.depth + 0.14
          );
          const flashMat = new THREE.MeshBasicMaterial({
            color: 0xffffff,
            transparent: true,
            opacity: 0.7,
          });
          const flashMesh = new THREE.Mesh(flashGeo, flashMat);
          flashMesh.position.set(result.placed.x, result.placed.y, result.placed.z);
          scene.add(flashMesh);
          flashEffect = { mesh: flashMesh, age: 0 };
        }
      } else if (window.PawgressSound) {
        window.PawgressSound.gameDrop();
      }

      updateHudScore(state.score);
      if (announceEl) {
        announceEl.textContent = `Skor ${state.score} lantai${result.isPerfect ? ', tepat!' : ''}.`;
      }

      movingMesh = createBlockMesh(THREE, state.moving, false);
      scene.add(movingMesh);

      cameraYTarget = 2.0 + result.placed.y;
    }

    syncRendererSize();
    resetGame();

    const onStagePointerDown = (event) => {
      if (!state || state.gameOver) {
        return;
      }
      if (event.target.closest('button, a')) {
        return;
      }
      event.preventDefault();
      handleDrop();
    };
    stageEl.addEventListener('pointerdown', onStagePointerDown);
    session.cleanups.push(() => stageEl.removeEventListener('pointerdown', onStagePointerDown));

    if (dropBtn) {
      const onDropClick = (event) => {
        event.preventDefault();
        handleDrop();
      };
      dropBtn.addEventListener('click', onDropClick);
      session.cleanups.push(() => dropBtn.removeEventListener('click', onDropClick));
    }

    if (restartBtn) {
      const onRestart = () => {
        resetGame();
      };
      restartBtn.addEventListener('click', onRestart);
      session.cleanups.push(() => restartBtn.removeEventListener('click', onRestart));
    }

    const onKeyDown = (event) => {
      if (session.destroyed) {
        return;
      }
      const tag = event.target?.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
        return;
      }
      if (document.querySelector('[data-px-modal-backdrop]:not([hidden])')) {
        return;
      }
      if (event.code === 'Space' || event.key === ' ') {
        if (state && !state.gameOver) {
          event.preventDefault();
          handleDrop();
        }
      } else if (event.key === 'Enter' && !event.target.closest('a, button')) {
        if (state && !state.gameOver) {
          event.preventDefault();
          handleDrop();
        }
      }
    };
    document.addEventListener('keydown', onKeyDown);
    session.cleanups.push(() => document.removeEventListener('keydown', onKeyDown));

    const onResize = () => {
      syncRendererSize();
    };
    window.addEventListener('resize', onResize);
    session.cleanups.push(() => window.removeEventListener('resize', onResize));

    let pausedByVisibility = document.hidden;
    let lastRenderTime = performance.now();
    let fpsSampleElapsed = 0;
    let fpsSampleFrames = 0;

    const onVisibilityChange = () => {
      pausedByVisibility = document.hidden;
      if (!pausedByVisibility) {
        lastRenderTime = performance.now();
      }
    };
    document.addEventListener('visibilitychange', onVisibilityChange);
    session.cleanups.push(() => document.removeEventListener('visibilitychange', onVisibilityChange));
    session.cleanups.push(() => {
      if (calloutTimeout) {
        clearTimeout(calloutTimeout);
        calloutTimeout = null;
      }
    });

    const MIN_FRAME_MS = 1000 / 60;

    function animate(now) {
      if (session.destroyed) {
        return;
      }
      session.rafId = requestAnimationFrame(animate);

      if (pausedByVisibility) {
        return;
      }

      const elapsedMs = now - lastRenderTime;
      if (elapsedMs < MIN_FRAME_MS - 1) {
        return;
      }
      lastRenderTime = now;

      const dt = Math.min(0.05, Math.max(0.001, elapsedMs / 1000));

      if (!qualityReduced) {
        fpsSampleElapsed += dt;
        fpsSampleFrames += 1;
        if (fpsSampleElapsed >= 1.6) {
          const avgFps = fpsSampleFrames / fpsSampleElapsed;
          if (avgFps < 30) {
            qualityReduced = true;
            syncRendererSize();
          }
          fpsSampleElapsed = 0;
          fpsSampleFrames = 0;
        }
      }

      if (state && !state.gameOver && movingMesh) {
        state = Rules.stepOscillation(state, dt);
        movingMesh.position.set(state.moving.x, state.moving.y, state.moving.z);
      }

      for (let i = fallingPieces.length - 1; i >= 0; i -= 1) {
        const piece = fallingPieces[i];
        piece.age += dt;
        piece.vy -= 18 * dt;
        piece.mesh.position.y += piece.vy * dt;
        piece.mesh.rotation.x += piece.rotSpeedX * dt;
        piece.mesh.rotation.z += piece.rotSpeedZ * dt;
        const opacity = Math.max(0, 1 - piece.age / 0.6);
        piece.mesh.material.opacity = opacity;

        if (piece.age >= 0.6) {
          scene.remove(piece.mesh);
          disposeObjectTree(piece.mesh);
          fallingPieces.splice(i, 1);
        }
      }

      if (flashEffect) {
        flashEffect.age += dt;
        const progress = flashEffect.age / 0.16;
        if (progress >= 1) {
          scene.remove(flashEffect.mesh);
          disposeObjectTree(flashEffect.mesh);
          flashEffect = null;
        } else {
          flashEffect.mesh.material.opacity = 0.7 * (1 - progress);
        }
      }

      cameraYCurrent += (cameraYTarget - cameraYCurrent) * Math.min(1, dt * 8);
      let shakeX = 0;
      let shakeY = 0;
      if (shakeTime > 0) {
        shakeTime = Math.max(0, shakeTime - dt);
        shakeX = (Math.random() - 0.5) * 0.25;
        shakeY = (Math.random() - 0.5) * 0.2;
      }

      camera.position.set(
        baseCamOffset.x + shakeX,
        cameraYCurrent + baseCamOffset.y + shakeY,
        baseCamOffset.z
      );
      camera.lookAt(0, cameraYCurrent - 1.5, 0);

      renderer.render(scene, camera);
    }

    session.rafId = requestAnimationFrame(animate);
  }

  if (!window.__pawgressTumpukWabulBound) {
    window.__pawgressTumpukWabulBound = true;
    document.addEventListener('DOMContentLoaded', initGamePage);
    document.addEventListener('turbo:load', initGamePage);
    window.addEventListener('pawgress:tumpuk-rules-ready', initGamePage);
    document.addEventListener('turbo:before-cache', destroyActiveSession);
    document.addEventListener('turbo:before-visit', destroyActiveSession);
  }

  if (document.readyState !== 'loading') {
    initGamePage();
  }
})();
