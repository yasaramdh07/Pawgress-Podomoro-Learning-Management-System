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

  function prefersReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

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

  function createWabulVoxelMesh(THREE, initialMood, options = {}) {
    const voxelSize = Number(options.voxelSize) || 0.1;
    const rotationY = options.rotationY !== undefined ? Number(options.rotationY) : Math.PI / 4;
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
      let idx = 0;

      for (let zLayer = -1; zLayer <= 1; zLayer += 1) {
        const isFront = zLayer === 1;
        for (let row = 0; row < 16; row += 1) {
          for (let col = 0; col < 16; col += 1) {
            const ch = isFront ? grid[row][col] : WABUL_BASE[row][col];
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
    mesh.rotation.y = rotationY;
    group.add(mesh);

    return {
      group,
      mesh,
      applyMood,
    };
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

  function computeInternalSize(stageEl, qualityReduced) {
    const rect = stageEl.getBoundingClientRect();
    const displayW = Math.max(240, rect.width || 320);
    const displayH = Math.max(240, rect.height || 360);
    const aspect = displayW / displayH;

    const maxWidth = qualityReduced ? 220 : 340;
    const minWidth = qualityReduced ? 200 : 270;
    const internalW = Math.round(Math.min(maxWidth, Math.max(minWidth, displayW * (qualityReduced ? 0.65 : 0.85))));
    const internalH = Math.max(180, Math.round(internalW / aspect));

    return { displayW, displayH, aspect, internalW, internalH };
  }

  window.PawgressGame3D = {
    THREE_CDN_URL,
    WABUL_COLORS,
    WABUL_BASE,
    WABUL_MOODS,
    prefersReducedMotion,
    csrfToken,
    supportsWebGL,
    loadThree,
    createWabulVoxelMesh,
    disposeObjectTree,
    computeInternalSize,
  };

  if (typeof window.dispatchEvent === 'function' && typeof Event === 'function') {
    window.dispatchEvent(new Event('pawgress:game3d-shared-ready'));
  }
})();
