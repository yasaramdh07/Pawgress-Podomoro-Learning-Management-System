(function () {
  'use strict';

  let activeSession = null;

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
      window.PawgressGame3D?.disposeObjectTree(session.scene);
    }
    if (Array.isArray(session.extraDisposables)) {
      session.extraDisposables.forEach((item) => {
        if (item && typeof item.dispose === 'function') {
          try {
            item.dispose();
          } catch (_e) {
            // ignore dispose errors
          }
        }
      });
      session.extraDisposables.length = 0;
    }
    if (session.renderer) {
      try {
        session.renderer.dispose();
      } catch (_e) {
        // ignore WebGL dispose errors
      }
    }
  }

  async function initWabulRunPage() {
    const root = document.querySelector('[data-px-wabul-run]');
    if (!root) {
      destroyActiveSession();
      return;
    }

    if (activeSession && activeSession.root === root && !activeSession.destroyed) {
      return;
    }

    destroyActiveSession();

    const Rules = window.WabulRunRules;
    const Shared = window.PawgressGame3D;
    const canvas = root.querySelector('[data-px-game-canvas]');
    const stageEl = root.querySelector('[data-px-game-stage]');
    const loadingEl = root.querySelector('[data-px-game-loading]');
    const errorEl = root.querySelector('[data-px-game-error]');
    const noWebglEl = root.querySelector('[data-px-game-no-webgl]');
    const retryBtn = root.querySelector('[data-px-game-retry]');
    const leftBtn = root.querySelector('[data-px-run-left]');
    const jumpBtn = root.querySelector('[data-px-run-jump]');
    const rightBtn = root.querySelector('[data-px-run-right]');
    const scoreEl = root.querySelector('[data-px-game-score]');
    const bestEl = root.querySelector('[data-px-game-best]');
    const coinsEl = root.querySelector('[data-px-run-coins]');
    const announceEl = root.querySelector('[data-px-game-announce]');
    const gameOverEl = root.querySelector('[data-px-game-over]');
    const gameOverTextEl = root.querySelector('[data-px-gameover-text]');
    const gameOverMetaEl = root.querySelector('[data-px-gameover-meta]');
    const gameOverMoodHappy = root.querySelector('[data-px-gameover-mood="excited"]');
    const gameOverMoodSad = root.querySelector('[data-px-gameover-mood="sad"]');
    const restartBtn = root.querySelector('[data-px-game-restart]');

    if (!canvas || !stageEl || !Rules || !Shared) {
      return;
    }

    const {
      prefersReducedMotion,
      csrfToken,
      supportsWebGL,
      loadThree,
      createWabulVoxelMesh,
      disposeObjectTree,
      computeInternalSize,
    } = Shared;

    const session = {
      root,
      destroyed: false,
      rafId: null,
      scene: null,
      renderer: null,
      cleanups: [],
    };
    activeSession = session;

    const setControlsEnabled = (enabled) => {
      [leftBtn, jumpBtn, rightBtn].forEach((btn) => {
        if (btn) {
          btn.disabled = !enabled;
        }
      });
    };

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
      setControlsEnabled(!visible);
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
        initWabulRunPage();
      };
      retryBtn.addEventListener('click', onRetry);
      session.cleanups.push(() => retryBtn.removeEventListener('click', onRetry));
    }

    showLoading(true);
    showError(false);
    showNoWebgl(false);
    setControlsEnabled(false);

    let THREE;
    try {
      THREE = await loadThree();
    } catch (_err) {
      if (!session.destroyed) {
        showLoading(false);
        showError(true);
        setControlsEnabled(false);
      }
      return;
    }

    if (session.destroyed || !document.body.contains(root)) {
      return;
    }

    showLoading(false);
    setControlsEnabled(true);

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
    dirLight.position.set(7, 16, 10);
    scene.add(ambientLight, dirLight);

    const frustumSize = 12.6;
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 120);
    const camPos = { x: 4.2, y: 8.8, z: 11.2 };
    const camTarget = { x: 0, y: 0.7, z: -7.2 };

    session.scene = scene;
    session.renderer = renderer;

    // Build static track & scrolling markers (flat Pawgress palette)
    const trackGroup = new THREE.Group();
    const roadMesh = new THREE.Mesh(
      new THREE.BoxGeometry(7.0, 0.4, 48),
      new THREE.MeshLambertMaterial({ color: 0x2b1b4a })
    );
    roadMesh.position.set(0, -0.2, -16);
    trackGroup.add(roadMesh);

    const railGeo = new THREE.BoxGeometry(0.32, 0.5, 48);
    const railMat = new THREE.MeshLambertMaterial({ color: 0x432d6f });
    [-3.65, 3.65].forEach((railX) => {
      const rail = new THREE.Mesh(railGeo, railMat);
      rail.position.set(railX, -0.1, -16);
      trackGroup.add(rail);
    });

    const stripeGeo = new THREE.BoxGeometry(0.14, 0.04, 1.8);
    const stripeMat = new THREE.MeshLambertMaterial({ color: 0x432d6f });
    const postGeo = new THREE.BoxGeometry(0.36, 0.55, 0.36);
    const postMintMat = new THREE.MeshLambertMaterial({ color: 0x7af0c4 });
    const postLavMat = new THREE.MeshLambertMaterial({ color: 0xc9a7ff });

    const scrollingProps = [];
    for (let z = -34; z <= 4; z += 4) {
      [-1.0, 1.0].forEach((divX) => {
        const stripe = new THREE.Mesh(stripeGeo, stripeMat);
        stripe.position.set(divX, 0.02, z);
        trackGroup.add(stripe);
        scrollingProps.push(stripe);
      });

      const mat = Math.abs(Math.round(z / 4)) % 2 === 0 ? postMintMat : postLavMat;
      [-4.1, 4.1].forEach((sideX) => {
        const post = new THREE.Mesh(postGeo, mat);
        post.position.set(sideX, 0.28, z);
        trackGroup.add(post);
        scrollingProps.push(post);
      });
    }
    scene.add(trackGroup);

    const obstacleMeshes = new Map();
    const coinMeshes = new Map();
    const entitiesGroup = new THREE.Group();
    scene.add(entitiesGroup);

    const obstacleGeos = {
      low: new THREE.BoxGeometry(Rules.OBSTACLE_WIDTH, Rules.LOW_OBSTACLE_HEIGHT, Rules.OBSTACLE_DEPTH),
      tall: new THREE.BoxGeometry(Rules.OBSTACLE_WIDTH, Rules.TALL_OBSTACLE_HEIGHT, Rules.OBSTACLE_DEPTH),
    };
    const obstacleMats = {
      low: new THREE.MeshLambertMaterial({ color: 0xff6ec7 }),
      tall: new THREE.MeshLambertMaterial({ color: 0xc9a7ff }),
    };
    const tallCapGeo = new THREE.BoxGeometry(Rules.OBSTACLE_WIDTH + 0.08, 0.18, Rules.OBSTACLE_DEPTH + 0.08);
    const tallCapMat = new THREE.MeshLambertMaterial({ color: 0xffe66d });
    const coinGeo = new THREE.BoxGeometry(0.55, 0.55, 0.22);
    const coinMat = new THREE.MeshLambertMaterial({ color: 0xffe66d });

    session.extraDisposables = [
      obstacleGeos.low,
      obstacleGeos.tall,
      obstacleMats.low,
      obstacleMats.tall,
      tallCapGeo,
      tallCapMat,
      coinGeo,
      coinMat,
    ];

    let bestScore = Math.max(0, Number(root.dataset.bestScore || 0));
    const scoreUrl = root.dataset.scoreUrl || '';

    let state = null;
    let wabul = null;
    let shakeTime = 0;
    let runTime = 0;
    let lastScoreShown = -1;
    let lastCoinsShown = -1;
    let submittingScore = false;
    let qualityReduced = false;

    function syncRendererSize() {
      if (session.destroyed) {
        return;
      }
      const { aspect, internalW, internalH } = computeInternalSize(stageEl, qualityReduced);
      renderer.setSize(internalW, internalH, false);

      camera.left = (-frustumSize * aspect) / 2;
      camera.right = (frustumSize * aspect) / 2;
      camera.top = frustumSize / 2;
      camera.bottom = -frustumSize / 2;
      camera.updateProjectionMatrix();
    }

    function updateHud(score, coins) {
      if (scoreEl && score !== lastScoreShown) {
        scoreEl.textContent = String(score);
        lastScoreShown = score;
      }
      if (coinsEl && coins !== lastCoinsShown) {
        coinsEl.textContent = String(coins);
        lastCoinsShown = coins;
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

    function showGameOverDialog(score, coins, isNewRecord, saveStatusText) {
      if (!gameOverEl) {
        return;
      }
      if (gameOverTextEl) {
        gameOverTextEl.textContent = isNewRecord
          ? `Rekor baru! ${score} lantai.`
          : `Wabul nabrak di ${score} lantai.`;
      }
      if (gameOverMetaEl) {
        const coinNote = coins > 0 ? `Koin: ${coins}. ` : '';
        gameOverMetaEl.textContent = coinNote + (saveStatusText || '');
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

    async function persistGameOverScore(score, coins) {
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
            game: 'wabul-run',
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
          updateHud(score, coins);
        }

        const isNewRecord = Boolean(data.is_new_record);
        if (wabul) {
          wabul.applyMood(isNewRecord ? 'excited' : 'sad');
        }
        showGameOverDialog(
          score,
          coins,
          isNewRecord,
          isNewRecord ? `Rekor terbaikmu kini ${bestScore} lantai!` : `Rekor terbaikmu: ${bestScore} lantai.`
        );

        if (announceEl) {
          announceEl.textContent = isNewRecord
            ? `Permainan selesai. Rekor baru ${score} lantai, koin ${coins}.`
            : `Permainan selesai. Skor ${score} lantai, koin ${coins}.`;
        }
      } catch (_err) {
        if (!session.destroyed && gameOverMetaEl) {
          gameOverMetaEl.textContent = 'Skor belum tersimpan. Cek koneksi lalu main lagi.';
        }
      } finally {
        submittingScore = false;
      }
    }

    function clearDynamicEntities() {
      obstacleMeshes.forEach((mesh) => {
        entitiesGroup.remove(mesh);
      });
      obstacleMeshes.clear();

      coinMeshes.forEach((mesh) => {
        entitiesGroup.remove(mesh);
      });
      coinMeshes.clear();
    }

    function syncEntitiesToScene(currentState) {
      const seenObstacles = new Set();
      currentState.obstacles.forEach((obs) => {
        seenObstacles.add(obs.id);
        let mesh = obstacleMeshes.get(obs.id);
        if (!mesh) {
          mesh = new THREE.Mesh(obstacleGeos[obs.kind], obstacleMats[obs.kind]);
          if (obs.kind === 'tall') {
            const cap = new THREE.Mesh(tallCapGeo, tallCapMat);
            cap.position.y = Rules.TALL_OBSTACLE_HEIGHT / 2 - 0.08;
            mesh.add(cap);
          }
          entitiesGroup.add(mesh);
          obstacleMeshes.set(obs.id, mesh);
        }
        mesh.position.set(obs.x, obs.height / 2, obs.z);
      });

      obstacleMeshes.forEach((mesh, id) => {
        if (!seenObstacles.has(id)) {
          entitiesGroup.remove(mesh);
          obstacleMeshes.delete(id);
        }
      });

      const seenCoins = new Set();
      currentState.coinsList.forEach((coin) => {
        if (coin.collected) {
          return;
        }
        seenCoins.add(coin.id);
        let mesh = coinMeshes.get(coin.id);
        if (!mesh) {
          mesh = new THREE.Mesh(coinGeo, coinMat);
          entitiesGroup.add(mesh);
          coinMeshes.set(coin.id, mesh);
        }
        mesh.position.set(coin.x, coin.y, coin.z);
        mesh.rotation.y = runTime * 3.2;
      });

      coinMeshes.forEach((mesh, id) => {
        if (!seenCoins.has(id)) {
          entitiesGroup.remove(mesh);
          coinMeshes.delete(id);
        }
      });
    }

    function resetGame() {
      clearDynamicEntities();
      if (wabul) {
        scene.remove(wabul.group);
        disposeObjectTree(wabul.group);
      }

      const seed = (Date.now() & 0x7fffffff) || 1337;
      state = Rules.createInitialState({ seed });
      runTime = 0;
      shakeTime = 0;
      lastScoreShown = -1;
      lastCoinsShown = -1;

      wabul = createWabulVoxelMesh(THREE, 'happy', {
        voxelSize: 0.085,
        rotationY: 0.22,
      });
      wabul.group.position.set(state.playerX, state.playerY, 0);
      scene.add(wabul.group);

      syncEntitiesToScene(state);
      hideGameOverDialog();
      setControlsEnabled(true);
      updateHud(0, 0);

      if (announceEl) {
        announceEl.textContent = 'Wabul Run dimulai. Skor 0.';
      }
    }

    function doMove(delta) {
      if (!state || state.gameOver || session.destroyed) {
        return;
      }
      state = Rules.moveLane(state, delta);
    }

    function doJump() {
      if (!state || state.gameOver || session.destroyed) {
        return;
      }
      const prevJumping = state.isJumping;
      state = Rules.triggerJump(state);
      if (!prevJumping && state.isJumping && window.PawgressSound) {
        window.PawgressSound.gameDrop();
      }
    }

    syncRendererSize();
    resetGame();

    if (leftBtn) {
      const onLeft = (e) => {
        e.preventDefault();
        doMove(-1);
      };
      leftBtn.addEventListener('click', onLeft);
      session.cleanups.push(() => leftBtn.removeEventListener('click', onLeft));
    }

    if (rightBtn) {
      const onRight = (e) => {
        e.preventDefault();
        doMove(1);
      };
      rightBtn.addEventListener('click', onRight);
      session.cleanups.push(() => rightBtn.removeEventListener('click', onRight));
    }

    if (jumpBtn) {
      const onJump = (e) => {
        e.preventDefault();
        doJump();
      };
      jumpBtn.addEventListener('click', onJump);
      session.cleanups.push(() => jumpBtn.removeEventListener('click', onJump));
    }

    if (restartBtn) {
      const onRestart = () => resetGame();
      restartBtn.addEventListener('click', onRestart);
      session.cleanups.push(() => restartBtn.removeEventListener('click', onRestart));
    }

    // Touch / pointer swipe + tap-to-jump directly on the 3D stage
    let swipeStart = null;
    let swipeConsumed = false;

    const onStagePointerDown = (event) => {
      if (!state || state.gameOver || event.target.closest('button, a')) {
        return;
      }
      swipeStart = { x: event.clientX, y: event.clientY, id: event.pointerId };
      swipeConsumed = false;
    };

    const onStagePointerMove = (event) => {
      if (!swipeStart || swipeConsumed || event.pointerId !== swipeStart.id) {
        return;
      }
      const dx = event.clientX - swipeStart.x;
      const dy = event.clientY - swipeStart.y;
      if (Math.abs(dx) >= 24 && Math.abs(dx) > Math.abs(dy) * 1.2) {
        swipeConsumed = true;
        doMove(dx < 0 ? -1 : 1);
      } else if (Math.abs(dy) >= 14 && Math.abs(dy) >= Math.abs(dx)) {
        // Vertical drag is reserved for native page scrolling (pan-y)
        swipeConsumed = true;
      }
    };

    const onStagePointerUp = (event) => {
      if (!swipeStart || event.pointerId !== swipeStart.id) {
        return;
      }
      const dist = Math.hypot(event.clientX - swipeStart.x, event.clientY - swipeStart.y);
      if (!swipeConsumed && dist < 14 && !event.target.closest('button, a')) {
        doJump();
      }
      swipeStart = null;
      swipeConsumed = false;
    };

    const onStagePointerCancel = () => {
      swipeStart = null;
      swipeConsumed = false;
    };

    stageEl.addEventListener('pointerdown', onStagePointerDown);
    stageEl.addEventListener('pointermove', onStagePointerMove);
    stageEl.addEventListener('pointerup', onStagePointerUp);
    stageEl.addEventListener('pointercancel', onStagePointerCancel);
    session.cleanups.push(() => {
      stageEl.removeEventListener('pointerdown', onStagePointerDown);
      stageEl.removeEventListener('pointermove', onStagePointerMove);
      stageEl.removeEventListener('pointerup', onStagePointerUp);
      stageEl.removeEventListener('pointercancel', onStagePointerCancel);
    });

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
      if (!state || state.gameOver) {
        return;
      }

      if (event.key === 'ArrowLeft' || event.key === 'a' || event.key === 'A') {
        event.preventDefault();
        doMove(-1);
      } else if (event.key === 'ArrowRight' || event.key === 'd' || event.key === 'D') {
        event.preventDefault();
        doMove(1);
      } else if (
        event.code === 'Space' ||
        event.key === ' ' ||
        event.key === 'ArrowUp' ||
        event.key === 'w' ||
        event.key === 'W'
      ) {
        event.preventDefault();
        doJump();
      }
    };
    document.addEventListener('keydown', onKeyDown);
    session.cleanups.push(() => document.removeEventListener('keydown', onKeyDown));

    const onResize = () => syncRendererSize();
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

      if (state && !state.gameOver) {
        runTime += dt;
        const step = Rules.stepGame(state, dt);
        state = step.state;

        const scrollDelta = state.speed * dt;
        scrollingProps.forEach((prop) => {
          prop.position.z += scrollDelta;
          if (prop.position.z > 6) {
            prop.position.z -= 40;
          }
        });

        if (step.collectedCoins > 0 && window.PawgressSound) {
          window.PawgressSound.coin();
        }

        if (state.score > bestScore && bestScore > 0 && wabul) {
          wabul.applyMood('excited');
        }

        if (wabul) {
          const bobY = state.isJumping || prefersReducedMotion()
            ? 0
            : Math.abs(Math.sin(runTime * 11)) * 0.08;
          wabul.group.position.set(state.playerX, state.playerY + bobY, 0);
        }

        syncEntitiesToScene(state);
        updateHud(state.score, state.coins);

        if (step.collided) {
          if (window.PawgressSound) {
            window.PawgressSound.gameOver();
          }
          if (!prefersReducedMotion()) {
            shakeTime = 0.25;
          }
          setControlsEnabled(false);
          const optimisticRecord = state.score > bestScore && state.score > 0;
          if (wabul) {
            wabul.applyMood(optimisticRecord ? 'excited' : 'sad');
          }
          showGameOverDialog(state.score, state.coins, optimisticRecord, 'Menyimpan skor...');
          persistGameOverScore(state.score, state.coins);
        }
      }

      let shakeX = 0;
      let shakeY = 0;
      if (shakeTime > 0) {
        shakeTime = Math.max(0, shakeTime - dt);
        shakeX = (Math.random() - 0.5) * 0.24;
        shakeY = (Math.random() - 0.5) * 0.18;
      }

      camera.position.set(camPos.x + shakeX, camPos.y + shakeY, camPos.z);
      camera.lookAt(camTarget.x, camTarget.y, camTarget.z);

      renderer.render(scene, camera);
    }

    session.rafId = requestAnimationFrame(animate);
  }

  if (!window.__pawgressWabulRunBound) {
    window.__pawgressWabulRunBound = true;
    document.addEventListener('DOMContentLoaded', initWabulRunPage);
    document.addEventListener('turbo:load', initWabulRunPage);
    window.addEventListener('pawgress:wabul-run-rules-ready', initWabulRunPage);
    window.addEventListener('pawgress:game3d-shared-ready', initWabulRunPage);
    document.addEventListener('turbo:before-cache', destroyActiveSession);
    document.addEventListener('turbo:before-visit', destroyActiveSession);
  }

  if (document.readyState !== 'loading') {
    initWabulRunPage();
  }
})();
