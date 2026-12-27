import { createLifecycle } from '../core/lifecycle.js';
import { bindToolUiControls } from '../ui-bindings.js';

export function init(rootEl) {
  const lifecycle = createLifecycle();
  bindToolUiControls(rootEl, lifecycle);
  return lifecycle;
}
