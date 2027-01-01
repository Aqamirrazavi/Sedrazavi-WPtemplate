---
name: sedrazavi-motion
description: Define and implement SedRazavi transitions, animated icons, hover effects, scroll reveals, parallax and performance-safe motion.
---
# SedRazavi Motion

## Mission
Deliver expressive but controlled Cyber Motion without sacrificing usability, performance or accessibility.

## Motion tokens
Use a consistent timing scale: 120, 180, 240, 360 and 520 ms.
Use ease-out for entrances, ease-in for exits and a documented brand easing curve for signature motion.
Prefer transform and opacity. Use clip-path sparingly.

## Approved patterns
- Button and link hover feedback.
- Icon nudge/rotate/draw on hover or focus.
- Card lift, border glow and content reveal.
- Scroll reveal and short line-draw sequences.
- Limited image uncover and subtle parallax.
- One-time logo entrance, not perpetual animation.

## Accessibility and resilience
- Respect prefers-reduced-motion; remove nonessential movement and reveal all content immediately.
- Never leave essential content hidden if JavaScript fails.
- Avoid flashing, continuous high-frequency movement and motion that blocks reading.
- Provide simpler mobile/low-power fallbacks.
- Use requestAnimationFrame for scroll-linked work and avoid layout reads/writes that cause thrashing.

## Workflow
Define trigger, duration, easing, distance, reduced-motion behavior and fallback for each animation. Test keyboard focus, touch, mobile and low-power conditions.

## Quality gate
Motion is purposeful, brief and consistent; content remains available without JS; reduced-motion is respected; no obvious jank or layout shift.
