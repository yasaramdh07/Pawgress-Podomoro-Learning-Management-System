const test = require('node:test');
const assert = require('node:assert/strict');
const rules = require('../../public/assets/js/tumpuk-wabul-rules.js');

function dropAt(state, offsetAlongAxis) {
  const top = state.stack[state.stack.length - 1];
  const axis = state.moving.axis;
  const custom = {
    ...state,
    moving: {
      ...state.moving,
      [axis]: top[axis] + offsetAlongAxis,
    },
  };
  return rules.evaluateDrop(custom);
}

test('initial state creates base tower, axis x mover, score 0', () => {
  const state = rules.createInitialState();
  assert.equal(state.score, 0);
  assert.equal(state.gameOver, false);
  assert.equal(state.stack.length, 1);
  assert.equal(state.moving.axis, 'x');
  assert.equal(state.moving.width, rules.INITIAL_SIZE);
  assert.equal(state.moving.depth, rules.INITIAL_SIZE);
});

test('stepOscillation moves and bounces within swing bounds', () => {
  let state = rules.createInitialState();
  const top = state.stack[0];
  const bounds = rules.swingBounds(top.x, state.moving.width);

  state.moving.x = bounds.max - 0.05;
  state.moving.direction = 1;
  state = rules.stepOscillation(state, 0.1);

  assert.ok(state.moving.x <= bounds.max);
  assert.equal(state.moving.direction, -1);

  state.moving.x = bounds.min + 0.05;
  state.moving.direction = -1;
  state = rules.stepOscillation(state, 0.1);

  assert.ok(state.moving.x >= bounds.min);
  assert.equal(state.moving.direction, 1);
});

test('partial overlap trims block, produces fallen overhang, alternates axis, and increments score', () => {
  const initial = rules.createInitialState();
  const res = dropAt(initial, 1.0);

  assert.equal(res.outcome, 'placed');
  assert.equal(res.isPerfect, false);
  assert.equal(res.state.score, 1);
  assert.equal(res.state.gameOver, false);
  assert.ok(Math.abs(res.placed.width - 2.0) < 1e-6);
  assert.ok(Math.abs(res.placed.x - 0.5) < 1e-6);
  assert.ok(res.fallen !== null);
  assert.ok(Math.abs(res.fallen.width - 1.0) < 1e-6);
  assert.ok(Math.abs(res.fallen.x - 2.0) < 1e-6);
  assert.equal(res.state.moving.axis, 'z');
  assert.ok(res.state.speed > initial.speed);
});

test('offset within 4 percent counts as perfect, preserves width, and snaps position', () => {
  const initial = rules.createInitialState();
  const res = dropAt(initial, 0.1); // 0.1 <= 0.04 * 3.0 = 0.12

  assert.equal(res.outcome, 'perfect');
  assert.equal(res.isPerfect, true);
  assert.equal(res.fallen, null);
  assert.equal(res.placed.x, 0);
  assert.equal(res.placed.width, rules.INITIAL_SIZE);
  assert.equal(res.perfectStreak, 1);
});

test('three consecutive perfects widen trimmed block and cap at initial width', () => {
  let state = rules.createInitialState();

  // Floor 1 (x-axis): trim width to 2.0
  let res = dropAt(state, 1.0);
  state = res.state;
  assert.ok(Math.abs(state.moving.width - 2.0) < 1e-6);

  // Floor 2 (z-axis): perfect 1 -> streak 1
  res = dropAt(state, 0.01);
  state = res.state;
  assert.equal(res.isPerfect, true);
  assert.equal(res.widened, false);

  // Floor 3 (x-axis): perfect 2 -> streak 2
  res = dropAt(state, 0.01);
  state = res.state;
  assert.equal(res.isPerfect, true);
  assert.equal(res.widened, false);

  // Floor 4 (z-axis): perfect 3 -> widens depth (still at INITIAL_SIZE, so stays capped)
  // Let's also trim depth on Floor 2 next to test visible growth on z-axis!
  assert.ok(res.placed.depth <= rules.INITIAL_SIZE);

  // Explicit test where active axis IS trimmed smaller than INITIAL_SIZE on the 3rd perfect:
  let narrow = rules.createInitialState();
  narrow = dropAt(narrow, 1.2).state; // x trimmed to 1.8; next axis is z
  narrow = dropAt(narrow, 0.0).state; // z perfect #1; next axis is x (width 1.8)
  narrow = dropAt(narrow, 0.0).state; // x perfect #2; next axis is z
  // Now simulate trimmed depth too so 3rd perfect on z grows visibly AND stays <= INITIAL_SIZE:
  let trimmedBoth = rules.createInitialState();
  trimmedBoth = dropAt(trimmedBoth, 1.0).state; // x width -> 2.0
  trimmedBoth = dropAt(trimmedBoth, 1.0).state; // z depth -> 2.0
  trimmedBoth = dropAt(trimmedBoth, 0.0).state; // x perfect 1
  trimmedBoth = dropAt(trimmedBoth, 0.0).state; // z perfect 2
  const third = dropAt(trimmedBoth, 0.0); // x perfect 3 -> width grows 2.0 + WIDEN_AMOUNT

  assert.equal(third.isPerfect, true);
  assert.equal(third.widened, true);
  assert.ok(Math.abs(third.placed.width - (2.0 + rules.WIDEN_AMOUNT)) < 1e-6);
  assert.ok(third.placed.width <= rules.INITIAL_SIZE);
});

test('miss with zero overlap triggers game over', () => {
  const initial = rules.createInitialState();
  const res = dropAt(initial, 3.5);

  assert.equal(res.outcome, 'gameover');
  assert.equal(res.state.gameOver, true);
  assert.equal(res.placed, null);
  assert.equal(res.state.score, 0);
});

test('speed caps at MAX_SPEED and palette cycles', () => {
  assert.equal(rules.speedForLevel(200), rules.MAX_SPEED);
  assert.equal(rules.colorForLevel(0), rules.BLOCK_PALETTE[0]);
  assert.equal(rules.colorForLevel(4), rules.BLOCK_PALETTE[0]);
});
