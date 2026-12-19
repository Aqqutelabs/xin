# Xinng Pages: Design System, Page Decks and Experience Builder PRD

Status: planned expansion of the existing Pages product  
Owner: Presence Squad  
Related sources: `XINNGPRDfull.md`, `tracker/index.php`, `tracker/pages-roadmap.js`

## Current state and boundary

Xinng Pages already supports owned personal, organization and event pages; slugs and public rendering; ordered content blocks; basic themes; draft/published state; preview; analytics; and QR/short-link connections. Authentication, organizations, credits, subscriptions, payment adapters, files and audit foundations also exist. These are the migration baseline.

Reusable design tokens, templates, media sections, corporate/event elements, AI draft generation and deeper analytics are partial. Page Decks, professional resume entities, registrar/DNS/TLS automation, dynamic widgets, motion presets, a visual scene editor and immersive SVG/3D experiences are planned, not shipped.

## Delivery contract

Pages remain mobile-first, fast, accessible and useful without advanced effects. Existing pages must survive every migration. Authoring, preview and published output use one versioned rendering contract. Public rendering never trusts stored HTML, URLs, SVG, scripts or provider responses. Ownership is enforced server-side. AI produces reviewable structured drafts. Financial concepts remain separate and auditable. Motion and immersive features require reduced-motion/static fallbacks and performance budgets.

Every `Pxx.yy` item is independently trackable in the existing tracker. It includes an objective and user story; functional, technical, frontend, backend and database work; integrations; security; analytics; accessibility; errors; dependencies; priority/status; acceptance; testing; affected files; and planned cycle. Done means responsive authoring/rendering, authorization, validation, observable recovery, analytics/audit events, automated critical-path tests, documentation and deployment evidence.

## P01 — Visual Foundation: Design Tokens, Themes and Responsive Foundations

1. `P01.01` Audit existing page presentation: templates, styles, breakpoints, renderer drift and migration risks.
2. `P01.02` Design token system: semantic color, spacing, radius, shadow, border, elevation and motion tokens.
3. `P01.03` Typography system: stacks, scale, weights, line length, rhythm, loading and fallbacks.
4. `P01.04` Responsive layout engine: mobile-first containers, grids, stacking, safe areas and breakpoints.
5. `P01.05` Reusable component styling: buttons, links, cards, media, navigation, forms and states.
6. `P01.06` Theme management: versioning, ownership, preview, publish, rollback and compatibility.
7. `P01.07` Initial theme presets for personal, creator, professional, company and event uses.
8. `P01.08` Accessibility/performance: WCAG 2.2 AA, reflow, asset budgets and Core Web Vitals gates.

## P02 — Visual Foundation: Media, Visual Sections and Professional Templates

1. `P02.01` Media management: owned uploads, validation, metadata, transformations, deletion and reuse.
2. `P02.02` Image configuration: crop, focal point, ratio, alt text, responsive sources and lazy loading.
3. `P02.03` Video hero: provider/direct rules, poster, captions, autoplay constraints and fallback.
4. `P02.04` Gallery layouts: grid, masonry, carousel and lightbox with keyboard/touch behavior.
5. `P02.05` Visual presets: hero, split, feature, testimonial, logo wall and CTA.
6. `P02.06` Versioned personal, portfolio, professional, company and event templates.
7. `P02.07` Safe template editing, reset, cloning and legacy migration.
8. `P02.08` Deterministic phone/tablet/desktop preview using the public renderer contract.

## P03 — Professional Elements: Identity, Credentials, Careers and Resumes

`P03.01` professional profile hero; `P03.02` career summary; `P03.03` ordered work experience; `P03.04` education; `P03.05` certifications with issuer/evidence; `P03.06` categorized skills; `P03.07` professional timeline; `P03.08` printable/exportable resume builder; `P03.09` contact and professional actions; `P03.10` canonical/search/social metadata. Records require ordering, visibility, date validation, ownership and accessible public output.

## P04 — Professional Elements: Portfolios, Corporate Elements and Functional Pages

`P04.01` project cards; `P04.02` case studies; `P04.03` case-study media; `P04.04` methodology; `P04.05` company profile; `P04.06` capabilities; `P04.07` services; `P04.08` products/catalogs; `P04.09` clients/partners; `P04.10` evidence-backed statistics/achievements; `P04.11` team directory; `P04.12` conversion cards; `P04.13` approved integrations; `P04.14` corporate template. Organization roles govern edits and integrations fail safely.

## P05 — Professional Elements: Multi-Page Profiles and Sliding Page Decks

`P05.01` deck/child/order/status model; `P05.02` child-page CRUD/reorder; `P05.03` independent professional identities; `P05.04` explicitly shared identity data; `P05.05` keyboard/touch deck navigation; `P05.06` horizontal transitions; `P05.07` canonical child URLs; `P05.08` history/deep links; `P05.09` career-specific resumes; `P05.10` deck/page analytics; `P05.11` mobile gesture, focus and overflow behavior. Child pages remain directly addressable and usable without JavaScript transitions.

## P06 — Intelligent Creation: Guided Creation and Document-to-Page

`P06.01` creation wizard; `P06.02` goal selection; `P06.03` guided collection; `P06.04` explainable template recommendation; `P06.05` automated assembly; `P06.06` validated document import; `P06.07` extraction with provenance/confidence; `P06.08` content mapping; `P06.09` multi-career separation; `P06.10` review/confirmation; `P06.11` idempotent draft generation; `P06.12` partial failure, retry and unsupported-file handling. Imports are private and never published without confirmation.

## P07 — Custom Domain Purchasing, Connection and Hosting

This is the domain-only seventh milestone. `P07.01` architecture/provider audit; `P07.02` availability search; `P07.03` purchase; `P07.04` management; `P07.05` connect existing domains; `P07.06` verified mapping; `P07.07` hosting; `P07.08` TLS; `P07.09` routing/canonical redirects; `P07.10` DNS; `P07.11` renewal; `P07.12` transfer/ownership; `P07.13` provider-neutral finance; `P07.14` takeover/abuse protection; `P07.15` scalable routing/cache operations; `P07.16` configurable pricing/entitlements. Searches do not reserve names; charges are server-verified; failed DNS/TLS states expose recovery guidance.

## P08 — Intelligent Creation: AI Page Composer and Intelligent Optimization

`P08.01` composer; `P08.02` intent classification; `P08.03` schema-valid generation; `P08.04` writing; `P08.05` layout recommendations; `P08.06` theme recommendations; `P08.07` reversible refinement; `P08.08` multi-page/deck generation; `P08.09` verification and claim warnings; `P08.10` preview/diff; `P08.11` estimated/reserved/finalized credits; `P08.12` accessibility, SEO and conversion optimization. Prompts/outputs follow retention rules; failures preserve user work.

## P09 — Interactivity: Functional Widgets and Dynamic Page Components

`P09.01` countdown; `P09.02` tabs; `P09.03` accordions; `P09.04` consent-aware forms; `P09.05` booking adapters; `P09.06` dynamic statistics; `P09.07` event widgets; `P09.08` QR/short-link widgets; `P09.09` galleries; `P09.10` consent-aware maps; `P09.11` permissioned dynamic data; `P09.12` sanitization, rate limits, CSP and abuse protection. Widgets render accessible static fallbacks.

## P10 — Interactivity: Motion, Scroll Effects and Page Transitions

`P10.01` preset engine; `P10.02` entrance effects; `P10.03` typography effects; `P10.04` hover/focus effects; `P10.05` scroll effects; `P10.06` deck transitions; `P10.07` optional cursor effects; `P10.08` duration/easing/intensity; `P10.09` reduced-motion and keyboard accessibility; `P10.10` CPU/layout-shift budgets; `P10.11` accurate preview. Motion cannot block reading, navigation or input.

## P11 — Experience Builder: Visual Scene Composer and Advanced Page Editing

`P11.01` versioned scene graph; `P11.02` editor shell; `P11.03` keyboard-capable drag/drop; `P11.04` responsive constraints; `P11.05` backgrounds; `P11.06` layers; `P11.07` allowlisted interactions; `P11.08` animation timeline; `P11.09` reusable templates; `P11.10` organization brand kits; `P11.11` responsive editing; `P11.12` undo/redo/version history; `P11.13` validation/preview/publish; `P11.14` sanitized CSP-compatible rendering. Publishing is transactional and recoverable.

## P12 — Premium Experiences: Cinematic, SVG, 3D and Immersive Experiences

`P12.01` cinematic sequencing; `P12.02` sanitized interactive SVG; `P12.03` accessible animated characters; `P12.04` lazy 3D scenes; `P12.05` product viewers; `P12.06` virtual exhibitions; `P12.07` environments; `P12.08` premium templates; `P12.09` device/network budgets and static fallback; `P12.10` configurable commercial entitlements/licensing; `P12.11` privacy-aware analytics. Core information remains available on unsupported devices.

## Interleaved timeline and release gates

The milestones are not a consecutive Pages-only block. P01 follows Pages stabilization; P02 sits among media work; P03 among identity/profile work; P04 among organizations/campaign conversion; P05 after canonical Page records; P06 among document automation; P07 among payments/enterprise operations; P08 after the AI gateway; P09 among Events/Flow integrations; P10 after widget accessibility; P11 among template/publishing operations; and P12 after performance, security and commercial gates.

Each milestone requires reversible rollout where warranted, migration/rollback instructions, old-page visual regression samples, ownership tests, public-render security tests, analytics reconciliation and production monitoring. P07 also requires provider/legal/commercial approval. P12 requires device-tier testing, explicit asset budgets and non-immersive fallbacks.
