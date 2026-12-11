const test = require('node:test');
const assert = require('node:assert/strict');
const rules = require('../../public/assets/js/wabul-run-rules.js');

test('seeded row generator is deterministic and always leaves at least one open lane', () => {
  const firstRunA = rules.generateRow(202612, -20, 0.8, 1);
  const firstRunB = rules.generateRow(202612, -20, 0.8, 1);
  const differentSeed = rules.generateRow(99999, -20, 0.8, 1);

  assert.deepEqual(firstRunA, firstRunB);
  assert.notEqual(firstRunA.rngState, differentSeed.rngState);

  let rng = 4242;
  let entityId = 1;
  for (let i = 0; i < 200; i += 1) {
    const row = rules.generateRow(rng, -24, Math.min(1, i / 100), entityId);
    rng = row.rngState;
    entityId = row.nextEntityId;
    assert.ok(row.obstacles.length >= 1 && row.obstacles.length <= 2, 'must never block all 3 lanes');
  }
});

test('moveLane switches left/right and clamps within [-1, 1]', () => {
  let state = rules.createInitialState({ seed: 100, emptyTrack: true });
  assert.equal(state.playerLane, 0);

  state = rules.moveLane(state, -1);
  assert.equal(state.playerLane, -1);

  state = rules.moveLane(state, -1);
  assert.equal(state.playerLane, -1);

  state = rules.moveLane(state, 1);
  assert.equal(state.playerLane, 0);

  state = rules.moveLane(state, 1);
  assert.equal(state.playerLane, 1);

  state = rules.moveLane(state, 1);
  assert.equal(state.playerLane, 1);
});

test('triggerJump launches upward and gravity returns Wabul smoothly to ground without double jump', () => {
  let state = rules.createInitialState({ seed: 100, emptyTrack: true });
  state = rules.triggerJump(state);

  assert.equal(state.isJumping, true);
  assert.equal(state.playerVy, rules.JUMP_VELOCITY);

  // Trying to jump mid-air is ignored
  let step = rules.stepGame(state, 0.1);
  state = step.state;
  assert.ok(state.playerY > 0);
  const midAirVy = state.playerVy;
  const doubleJumpAttempt = rules.triggerJump(state);
  assert.equal(doubleJumpAttempt.playerVy, midAirVy);

  // Step until landed back at ground
  let landed = false;
  for (let i = 0; i < 40; i += 1) {
    step = rules.stepGame(state, 0.05);
    state = step.state;
    if (step.landed) {
      landed = true;
      break;
    }
  }

  assert.equal(landed, true);
  assert.equal(state.playerY, 0);
  assert.equal(state.isJumping, false);
});

test('collision with ground obstacle ends game, jumping over low obstacle succeeds, and lane dodge succeeds', () => {
  const base = rules.createInitialState({ seed: 100, emptyTrack: true });

  // Ground hit on center lane
  const hitState = {
    ...base,
    obstacles: [
      {
        id: 1,
        lane: 0,
        kind: 'low',
        x: 0,
        z: -0.45,
        width: rules.OBSTACLE_WIDTH,
        height: rules.LOW_OBSTACLE_HEIGHT,
        depth: rules.OBSTACLE_DEPTH,
        color: rules.OBSTACLE_COLORS.low,
      },
    ],
  };
  const hitStep = rules.stepGame(hitState, 0.05);
  assert.equal(hitStep.collided, true);
  assert.equal(hitStep.state.gameOver, true);

  // Jumping above low obstacle clears it
  let jumpedState = rules.triggerJump({
    ...base,
    obstacles: [
      {
        id: 2,
        lane: 0,
        kind: 'low',
        x: 0,
        z: -1.8,
        width: rules.OBSTACLE_WIDTH,
        height: rules.LOW_OBSTACLE_HEIGHT,
        depth: rules.OBSTACLE_DEPTH,
        color: rules.OBSTACLE_COLORS.low,
      },
    ],
  });
  let survived = true;
  for (let i = 0; i < 12; i += 1) {
    const res = rules.stepGame(jumpedState, 0.04);
    jumpedState = res.state;
    if (res.collided) {
      survived = false;
    }
  }
  assert.equal(survived, true);

  // Switching to lane +1 clears tall obstacle in lane 0
  let dodgedState = rules.moveLane(
    {
      ...base,
      obstacles: [
        {
          id: 3,
          lane: 0,
          kind: 'tall',
          x: 0,
          z: -2.8,
          width: rules.OBSTACLE_WIDTH,
          height: rules.TALL_OBSTACLE_HEIGHT,
          depth: rules.OBSTACLE_DEPTH,
          color: rules.OBSTACLE_COLORS.tall,
        },
      ],
    },
    1
  );
  for (let i = 0; i < 14; i += 1) {
    const res = rules.stepGame(dodgedState, 0.04);
    dodgedState = res.state;
    assert.equal(res.collided, false);
  }
  assert.ok(Math.abs(dodgedState.playerX - rules.LANE_WIDTH) < 0.01);
});

test('coin collection increments coins once and score/speed scale smoothly up to cap', () => {
  let state = {
    ...rules.createInitialState({ seed: 100, emptyTrack: true }),
    coinsList: [
      {
        id: 10,
        lane: 0,
        x: 0,
        y: rules.COIN_GROUND_Y,
        z: -0.45,
        collected: false,
        color: rules.COIN_COLOR,
      },
    ],
  };

  const step1 = rules.stepGame(state, 0.05);
  assert.equal(step1.collectedCoins, 1);
  assert.equal(step1.state.coins, 1);

  const step2 = rules.stepGame(step1.state, 0.05);
  assert.equal(step2.collectedCoins, 0);
  assert.equal(step2.state.coins, 1);

  assert.equal(rules.speedForScore(1000), rules.MAX_SPEED);
});
