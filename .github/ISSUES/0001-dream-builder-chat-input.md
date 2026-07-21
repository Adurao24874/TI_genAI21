---
title: "Expose Dream Builder in chat input (make Dream Builder the chat 'send' / quick-access control)"
labels: enhancement, ux, chatbot
assignees: []
---

## Summary

The Dream Builder is currently accessible via a header action and (previously) a floating button. We should surface the Dream Builder directly in the chat input area — ideally as a combined/alternate action for the send button — so users can invoke the iterative Dream Builder flow from the same affordance they use to send messages.

## Motivation

- Users expect primary actions (send, quick-builder) to live in the chat input.
- Reduces cognitive friction and increases discovery for the Dream Builder wizard.
- Enables a compact mobile-friendly UX: long-press / secondary action on the send button can open Dream Builder.

## Acceptance criteria

- [ ] Dream Builder is available as a primary or secondary action in the chat input area (desktop + mobile).
- [ ] Existing `openDreamBuilder()` behaviour is preserved (no regressions in the modal flow).
- [ ] Keyboard accessibility: Dream Builder can be invoked from keyboard (shortcut or focusable control).
- [ ] Unit/integration test asserts button exists in the chat input and that `openDreamBuilder()` is callable.
- [ ] Visual QA: Chat input layout is not broken at narrow widths (<= 420px).

## Desired UX (recommendation)

- Primary: a split-send button in the input area — tap paper-plane to send, tap star icon (or long-press) to open Dream Builder.
- Alternative: keep send button as-is and add a smaller star button immediately left of it inside `.chat-input-wrapper`.

## Implementation notes

- Files to touch: `public/ai_property_chatbot.html` (markup + styles + small input-area JS), `tests/test_chatbot_integration.py` (add UI smoke test), optionally `public/css/*` if extracted.
- Behaviour:
  - Click star → `openDreamBuilder()` (existing function).
  - Long-press send (mobile) → open Dream Builder (optional, progressive enhancement).
  - Preserve existing `Refine` affordances and header access.

## Suggested acceptance tests

- DOM test: `#messageInput` sibling contains `.dream-toggle-btn` and clicking it calls `openDreamBuilder()`.
- E2E: simulate user opening Dream Builder from input, fill one step, confirm it posts `dream_builder` payload to `chatbot_api.php` and that `property_search.php` is invoked.

## Priority & estimate

- Priority: P2 (UX improvement, small scope)
- Rough estimate: 2–4h (markup + styles + 1 integration test + visual QA)

---

Please tag UX or PM for final wording/icons before making the mobile long-press enhancement.
