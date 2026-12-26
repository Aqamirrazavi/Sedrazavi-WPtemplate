# Legal Firm Product Design System

## Product direction
A restrained editorial identity for a professional law firm: warm paper surfaces, deep ink/navy typography, muted brass accents, clear typographic hierarchy and generous whitespace. Avoid decorative gradients, excessive glass effects, noisy dashboards and generic agency-style cards.

## Theme/plugin separation
- Theme owns presentation: global tokens, responsive shell, navigation, homepage sections, content templates and editor styling.
- Legal Core owns durable content and workflows: public legal services, private case records, private consultation requests, expertise taxonomy and a native Gutenberg consultation block.
- Elementor is an optional presentation layer. Pages authored with Elementor render through the standard content pipeline; no Elementor dependency is required for the theme or plugin.
- Gutenberg remains first-class. Service content is REST-enabled; private records are not exposed through public REST endpoints.

## Experience principles
1. Lead with the legal problem and the next clear action, not self-promotional claims.
2. Explain process, scope and expectations without guaranteeing legal outcomes.
3. Keep contact and consultation actions visible without obstructing reading.
4. Use semantic landmarks, heading order, visible focus, skip links and reduced-motion support.
5. Use logical CSS properties and responsive layouts for RTL/LTR.
6. Keep forms short, labels persistent, errors actionable and consent explicit.
7. Do not collect highly sensitive case documents through the public inquiry form.

## Security and privacy boundaries
- Consultation submissions are nonce-protected, server-validated, honeypot-protected and rate-limited.
- Consultation records and case records are non-public post types and excluded from public REST/search.
- Case access is not yet a full client portal ACL. Before production use with real client files, implement dedicated roles/capabilities, per-case authorization, audit logs, retention/deletion policy, encrypted backups and secure document delivery.
- The public consultation form should not request national identifiers, court credentials or confidential evidence.

## Quality gates
The legal PHP lint workflow checks syntax on PHP 8.2. It does not replace WordPress runtime tests, Elementor editor/frontend checks, keyboard/screen-reader review, performance profiling or penetration testing. Those remain release gates.
