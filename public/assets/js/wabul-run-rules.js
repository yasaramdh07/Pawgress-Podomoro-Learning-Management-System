(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }
  if (root) {
    root.WabulRunRules = api;
    if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function' && typeof Event === 'function') {
      window.dispatchEvent(new Event('pawgress:wabul-run-rules-ready'));
    }
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const LANES = [-1, 0, 1];
  const LANE_WIDTH = 2.0;
  const LANE_SWITCH_SPEED = 16.0;
  const GRAVITY = 32.0;
  const JUMP_VELOCITY = 11.8;
  const BASE_SPEED = 9.0;
  const SPEED_PER_FLOOR = 0.03;
  const MAX_SPEED = 20.0;
  const DISTANCE_SCALE = 0.5;
  const SPAWN_Z = -34.0;
  const DESPAWN_Z = 6.0;
  const LOW_OBSTACLE_HEIGHT = 1.05;
  const TALL_OBSTACLE_HEIGHT = 2.25;
  const OBSTACLE_WIDTH = 1.35;
  const OBSTACLE_DEPTH = 1.1;
  const COIN_GROUND_Y = 0.65;
  const COIN_AIR_Y = 1.65;
  const OBSTACLE_COLORS = {
    low: '#ff6ec7',
    tall: '#c9a7ff',
  };
  const COIN_COLOR = '#ffe66d';

  function normalizeSeed(seed) {
    const num = Number(seed);
    if (!Number.isFinite(num) || (num >>> 0) === 0) {
      return 1337;
    }
    return num >>> 0;
  }

  function nextRandom(rngState) {
    let t = (normalizeSeed(rngState) + 0x6d2b79f5) >>> 0;
    let x = Math.imul(t ^ (t >>> 15), t | 1);
    x ^= x + Math.imul(x ^ (x >>> 7), x | 61);
    const value = ((x ^ (x >>> 14)) >>> 0) / 4294967296;
    return {
      value,
      rngState: t,
    };
  }

  function speedForScore(score) {
    const safeScore = Math.max(0, Number(score) || 0);
    return Math.min(MAX_SPEED, BASE_SPEED + safeScore * SPEED_PER_FLOOR);
  }

  function rowSpacingForDifficulty(difficulty) {
    const safeDiff = Math.max(0, Math.min(1, Number(difficulty) || 0));
    return Math.max(7.4, 11.2 - safeDiff * 3.6);
  }

  function generateRow(rngState, rowZ, difficulty, startEntityId) {
    const safeDiff = Math.max(0, Math.min(1, Number(difficulty) || 0));
    let rng = normalizeSeed(rngState);
    let entityId = Math.max(1, Math.floor(Number(startEntityId) || 1));

    let r = nextRandom(rng);
    rng = r.rngState;
    const obstacleCount = safeDiff >= 0.25 && r.value > 0.55 ? 2 : 1;

    const pool = [-1, 0, 1];
    for (let i = pool.length - 1; i > 0; i -= 1) {
      r = nextRandom(rng);
      rng = r.rngState;
      const swapIdx = Math.floor(r.value * (i + 1));
      const tmp = pool[i];
      pool[i] = pool[swapIdx];
      pool[swapIdx] = tmp;
    }

    const obstacleLanes = pool.slice(0, obstacleCount);
    const openLanes = pool.slice(obstacleCount);

    const obstacles = obstacleLanes.map((lane) => {
      r = nextRandom(rng);
      rng = r.rngState;
      const isTall = r.value > (0.68 - safeDiff * 0.24);
      const kind = isTall ? 'tall' : 'low';
      const height = isTall ? TALL_OBSTACLE_HEIGHT : LOW_OBSTACLE_HEIGHT;
      const id = entityId;
      entityId += 1;

      return {
        id,
        lane,
        kind,
        x: lane * LANE_WIDTH,
        z: rowZ,
        width: OBSTACLE_WIDTH,
        height,
        depth: OBSTACLE_DEPTH,
        color: OBSTACLE_COLORS[kind],
      };
    });

    const coins = [];
    r = nextRandom(rng);
    rng = r.rngState;
    if (r.value > 0.22) {
      const lowObstacle = obstacles.find((obs) => obs.kind === 'low');
      r = nextRandom(rng);
      rng = r.rngState;
      if (lowObstacle && r.value > 0.55) {
        const id = entityId;
        entityId += 1;
        coins.push({
          id,
          lane: lowObstacle.lane,
          x: lowObstacle.x,
          y: COIN_AIR_Y,
          z: rowZ,
          collected: false,
          color: COIN_COLOR,
        });
      } else if (openLanes.length > 0) {
        r = nextRandom(rng);
        rng = r.rngState;
        const coinLane = openLanes[Math.floor(r.value * openLanes.length)];
        const id = entityId;
        entityId += 1;
        coins.push({
          id,
          lane: coinLane,
          x: coinLane * LANE_WIDTH,
          y: COIN_GROUND_Y,
          z: rowZ,
          collected: false,
          color: COIN_COLOR,
        });
      }
    }

    return {
      obstacles,
      coins,
      rngState: rng,
      nextEntityId: entityId,
    };
  }

  function createInitialState(options = {}) {
    let rngState = normalizeSeed(options.seed);
    let nextEntityId = 1;
    let obstacles = [];
    let coinsList = [];

    if (!options.emptyTrack) {
      [-18.0, -29.0].forEach((rowZ) => {
        const generated = generateRow(rngState, rowZ, 0, nextEntityId);
        rngState = generated.rngState;
        nextEntityId = generated.nextEntityId;
        obstacles = obstacles.concat(generated.obstacles);
        coinsList = coinsList.concat(generated.coins);
      });
    }

    return {
      playerLane: 0,
      playerX: 0,
      playerY: 0,
      playerVy: 0,
      isJumping: false,
      distance: 0,
      score: 0,
      coins: 0,
      speed: BASE_SPEED,
      gameOver: false,
      rngState,
      nextEntityId,
      distanceSinceSpawn: 0,
      obstacles,
      coinsList,
    };
  }

  function moveLane(state, delta) {
    if (!state || state.gameOver) {
      return state;
    }
    const dir = delta < 0 ? -1 : delta > 0 ? 1 : 0;
    const nextLane = Math.max(-1, Math.min(1, state.playerLane + dir));
    if (nextLane === state.playerLane) {
      return state;
    }
    return {
      ...state,
      playerLane: nextLane,
    };
  }

  function triggerJump(state) {
    if (!state || state.gameOver || state.playerY > 0.001) {
      return state;
    }
    return {
      ...state,
      playerVy: JUMP_VELOCITY,
      isJumping: true,
    };
  }

  function stepGame(state, dtSeconds) {
    if (!state || state.gameOver) {
      return {
        state,
        collided: false,
        collectedCoins: 0,
        landed: false,
      };
    }

    const dt = Math.max(0, Number(dtSeconds) || 0);
    if (dt === 0) {
      return {
        state,
        collided: false,
        collectedCoins: 0,
        landed: false,
      };
    }

    const targetX = state.playerLane * LANE_WIDTH;
    const xDiff = targetX - state.playerX;
    const maxStepX = LANE_SWITCH_SPEED * dt;
    const nextX = Math.abs(xDiff) <= maxStepX
      ? targetX
      : state.playerX + Math.sign(xDiff) * maxStepX;

    let nextY = state.playerY + state.playerVy * dt;
    let nextVy = state.playerVy - GRAVITY * dt;
    let nextJumping = state.isJumping;
    let landed = false;

    if (nextY <= 0) {
      if (state.playerY > 0 || state.playerVy < 0) {
        landed = state.isJumping;
      }
      nextY = 0;
      nextVy = 0;
      nextJumping = false;
    }

    const forwardTravel = state.speed * dt;
    const nextDistance = state.distance + forwardTravel * DISTANCE_SCALE;
    const nextScore = Math.floor(nextDistance);
    const nextSpeed = speedForScore(nextScore);

    let nextObstacles = [];
    for (let i = 0; i < state.obstacles.length; i += 1) {
      const obs = state.obstacles[i];
      const nextZ = obs.z + forwardTravel;
      if (nextZ <= DESPAWN_Z) {
        nextObstacles.push({ ...obs, z: nextZ });
      }
    }

    let nextCoinsList = [];
    for (let i = 0; i < state.coinsList.length; i += 1) {
      const coin = state.coinsList[i];
      const nextZ = coin.z + forwardTravel;
      if (!coin.collected && nextZ <= DESPAWN_Z) {
        nextCoinsList.push({ ...coin, z: nextZ });
      }
    }

    let rngState = state.rngState;
    let nextEntityId = state.nextEntityId;
    let distanceSinceSpawn = state.distanceSinceSpawn + forwardTravel;
    const difficulty = Math.min(1, nextScore / 250);
    const spacing = rowSpacingForDifficulty(difficulty);

    while (distanceSinceSpawn >= spacing) {
      distanceSinceSpawn -= spacing;
      const generated = generateRow(rngState, SPAWN_Z, difficulty, nextEntityId);
      rngState = generated.rngState;
      nextEntityId = generated.nextEntityId;
      nextObstacles = nextObstacles.concat(generated.obstacles);
      nextCoinsList = nextCoinsList.concat(generated.coins);
    }

    let collectedCoins = 0;
    nextCoinsList = nextCoinsList.map((coin) => {
      if (
        !coin.collected &&
        Math.abs(nextX - coin.x) < 0.85 &&
        Math.abs(coin.z) < 0.85 &&
        Math.abs(nextY + 0.65 - coin.y) < 0.95
      ) {
        collectedCoins += 1;
        return { ...coin, collected: true };
      }
      return coin;
    });

    let collided = false;
    for (let i = 0; i < nextObstacles.length; i += 1) {
      const obs = nextObstacles[i];
      if (
        Math.abs(nextX - obs.x) < 0.72 &&
        Math.abs(obs.z) < 0.68 &&
        nextY < obs.height - 0.12
      ) {
        collided = true;
        break;
      }
    }

    return {
      state: {
        playerLane: state.playerLane,
        playerX: nextX,
        playerY: nextY,
        playerVy: nextVy,
        isJumping: nextJumping,
        distance: nextDistance,
        score: nextScore,
        coins: state.coins + collectedCoins,
        speed: nextSpeed,
        gameOver: collided,
        rngState,
        nextEntityId,
        distanceSinceSpawn,
        obstacles: nextObstacles,
        coinsList: nextCoinsList,
      },
      collided,
      collectedCoins,
      landed,
    };
  }

  return {
    LANES,
    LANE_WIDTH,
    LANE_SWITCH_SPEED,
    GRAVITY,
    JUMP_VELOCITY,
    BASE_SPEED,
    SPEED_PER_FLOOR,
    MAX_SPEED,
    DISTANCE_SCALE,
    SPAWN_Z,
    DESPAWN_Z,
    LOW_OBSTACLE_HEIGHT,
    TALL_OBSTACLE_HEIGHT,
    COIN_GROUND_Y,
    COIN_AIR_Y,
    OBSTACLE_COLORS,
    COIN_COLOR,
    normalizeSeed,
    nextRandom,
    speedForScore,
    rowSpacingForDifficulty,
    generateRow,
    createInitialState,
    moveLane,
    triggerJump,
    stepGame,
  };
});
