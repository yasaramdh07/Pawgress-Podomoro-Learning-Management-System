(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }
  if (root) {
    root.TumpukWabulRules = api;
    if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function' && typeof Event === 'function') {
      window.dispatchEvent(new Event('pawgress:tumpuk-rules-ready'));
    }
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const INITIAL_SIZE = 3.0;
  const BLOCK_HEIGHT = 0.55;
  const PERFECT_TOLERANCE_RATIO = 0.04;
  const PERFECT_STREAK_FOR_WIDEN = 3;
  const WIDEN_AMOUNT = 0.24;
  const BASE_SPEED = 2.6;
  const SPEED_INCREMENT = 0.09;
  const MAX_SPEED = 6.2;
  const SWING_MARGIN = 2.1;
  const BLOCK_PALETTE = ['#ff6ec7', '#c9a7ff', '#7af0c4', '#ffe66d'];

  function colorForLevel(level) {
    const safeLevel = Math.max(0, Math.floor(level));
    return BLOCK_PALETTE[safeLevel % BLOCK_PALETTE.length];
  }

  function speedForLevel(level) {
    const safeLevel = Math.max(0, Number(level) || 0);
    return Math.min(MAX_SPEED, BASE_SPEED + safeLevel * SPEED_INCREMENT);
  }

  function swingBounds(center, topSize) {
    const span = Math.max(INITIAL_SIZE * 0.6, Number(topSize) || INITIAL_SIZE) + SWING_MARGIN;
    return {
      min: center - span,
      max: center + span,
    };
  }

  function createMovingBlock(topBlock, score, movingWidth, movingDepth) {
    const nextLevel = score + 1;
    const axis = nextLevel % 2 === 1 ? 'x' : 'z';
    const startPositive = nextLevel % 4 >= 2;
    const bounds = swingBounds(topBlock[axis], axis === 'x' ? movingWidth : movingDepth);

    return {
      level: nextLevel,
      axis,
      direction: startPositive ? -1 : 1,
      x: axis === 'x' ? (startPositive ? bounds.max : bounds.min) : topBlock.x,
      z: axis === 'z' ? (startPositive ? bounds.max : bounds.min) : topBlock.z,
      y: topBlock.y + BLOCK_HEIGHT,
      width: movingWidth,
      depth: movingDepth,
      color: colorForLevel(nextLevel),
    };
  }

  function createInitialState() {
    const baseBlock = {
      level: 0,
      x: 0,
      z: 0,
      y: 0,
      width: INITIAL_SIZE,
      depth: INITIAL_SIZE,
      color: colorForLevel(0),
    };

    return {
      score: 0,
      perfectStreak: 0,
      gameOver: false,
      speed: speedForLevel(0),
      stack: [baseBlock],
      moving: createMovingBlock(baseBlock, 0, INITIAL_SIZE, INITIAL_SIZE),
    };
  }

  function stepOscillation(state, dtSeconds) {
    if (!state || state.gameOver || !state.moving) {
      return state;
    }

    const dt = Math.max(0, Number(dtSeconds) || 0);
    if (dt === 0) {
      return state;
    }

    const topBlock = state.stack[state.stack.length - 1];
    const moving = { ...state.moving };
    const axis = moving.axis;
    const activeSize = axis === 'x' ? moving.width : moving.depth;
    const bounds = swingBounds(topBlock[axis], activeSize);

    let nextPos = moving[axis] + moving.direction * state.speed * dt;
    let nextDir = moving.direction;

    if (nextPos >= bounds.max) {
      nextPos = bounds.max - (nextPos - bounds.max);
      nextDir = -1;
    } else if (nextPos <= bounds.min) {
      nextPos = bounds.min + (bounds.min - nextPos);
      nextDir = 1;
    }

    nextPos = Math.min(bounds.max, Math.max(bounds.min, nextPos));
    moving[axis] = nextPos;
    moving.direction = nextDir;

    return {
      ...state,
      moving,
    };
  }

  function evaluateDrop(state) {
    if (!state || state.gameOver || !state.moving) {
      return {
        state,
        outcome: 'gameover',
        placed: null,
        fallen: null,
        isPerfect: false,
        widened: false,
        perfectStreak: 0,
      };
    }

    const topBlock = state.stack[state.stack.length - 1];
    const moving = state.moving;
    const axis = moving.axis;
    const movingPos = moving[axis];
    const topPos = topBlock[axis];
    const movingSize = axis === 'x' ? moving.width : moving.depth;
    const topSize = axis === 'x' ? topBlock.width : topBlock.depth;

    const movingMin = movingPos - movingSize / 2;
    const movingMax = movingPos + movingSize / 2;
    const topMin = topPos - topSize / 2;
    const topMax = topPos + topSize / 2;

    const overlapStart = Math.max(movingMin, topMin);
    const overlapEnd = Math.min(movingMax, topMax);
    const overlap = overlapEnd - overlapStart;

    if (overlap <= 0.0001) {
      const fallenBlock = { ...moving };
      return {
        state: {
          ...state,
          gameOver: true,
        },
        outcome: 'gameover',
        placed: null,
        fallen: fallenBlock,
        isPerfect: false,
        widened: false,
        perfectStreak: 0,
      };
    }

    const delta = movingPos - topPos;
    const absDelta = Math.abs(delta);
    const isPerfect = absDelta <= topSize * PERFECT_TOLERANCE_RATIO;

    let placedWidth = moving.width;
    let placedDepth = moving.depth;
    let placedX = moving.x;
    let placedZ = moving.z;
    let fallen = null;
    let nextStreak = 0;
    let achievedStreak = 0;
    let widened = false;

    if (isPerfect) {
      placedX = topBlock.x;
      placedZ = topBlock.z;

      achievedStreak = state.perfectStreak + 1;
      if (achievedStreak >= PERFECT_STREAK_FOR_WIDEN) {
        if (axis === 'x') {
          const grown = Math.min(INITIAL_SIZE, placedWidth + WIDEN_AMOUNT);
          widened = grown > placedWidth + 0.0001;
          placedWidth = grown;
        } else {
          const grown = Math.min(INITIAL_SIZE, placedDepth + WIDEN_AMOUNT);
          widened = grown > placedDepth + 0.0001;
          placedDepth = grown;
        }
        nextStreak = 0;
      } else {
        nextStreak = achievedStreak;
      }
    } else {
      const placedCenter = (overlapStart + overlapEnd) / 2;
      if (axis === 'x') {
        placedX = placedCenter;
        placedWidth = overlap;
      } else {
        placedZ = placedCenter;
        placedDepth = overlap;
      }

      const cutSize = movingSize - overlap;
      if (cutSize > 0.0001) {
        const cutCenter = delta > 0
          ? overlapEnd + cutSize / 2
          : overlapStart - cutSize / 2;

        fallen = {
          level: moving.level,
          x: axis === 'x' ? cutCenter : moving.x,
          z: axis === 'z' ? cutCenter : moving.z,
          y: moving.y,
          width: axis === 'x' ? cutSize : moving.width,
          depth: axis === 'z' ? cutSize : moving.depth,
          color: moving.color,
        };
      }
    }

    const placed = {
      level: moving.level,
      x: placedX,
      z: placedZ,
      y: moving.y,
      width: placedWidth,
      depth: placedDepth,
      color: moving.color,
    };

    const nextScore = state.score + 1;
    const nextStack = state.stack.concat(placed);
    const nextMoving = createMovingBlock(placed, nextScore, placedWidth, placedDepth);

    return {
      state: {
        score: nextScore,
        perfectStreak: nextStreak,
        gameOver: false,
        speed: speedForLevel(nextScore),
        stack: nextStack,
        moving: nextMoving,
      },
      outcome: isPerfect ? 'perfect' : 'placed',
      placed,
      fallen,
      isPerfect,
      widened,
      perfectStreak: achievedStreak,
    };
  }

  return {
    INITIAL_SIZE,
    BLOCK_HEIGHT,
    PERFECT_TOLERANCE_RATIO,
    PERFECT_STREAK_FOR_WIDEN,
    WIDEN_AMOUNT,
    BASE_SPEED,
    SPEED_INCREMENT,
    MAX_SPEED,
    SWING_MARGIN,
    BLOCK_PALETTE,
    colorForLevel,
    speedForLevel,
    swingBounds,
    createInitialState,
    stepOscillation,
    evaluateDrop,
  };
});
