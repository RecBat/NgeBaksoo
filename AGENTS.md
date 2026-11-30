# NgeBaksoo frontend

These instructions apply to the public storefront and seller admin in this repository.

- Read the [NgeBaksoo frontend skill](.agents/skills/ngebaksoo-frontend/SKILL.md) before planning, creating, or editing either interface. It defines the shared visual language, Laravel file layout, and reuse rules.
- Reuse the common storefront and seller design tokens, components, and behaviors. Check for existing shared code first. In the same change, extract any UI, styling, formatting, or behavior with an identified reuse case or a consistency requirement, even if the change implements only its first caller.
- Keep Blade views, components, and assets in their conventional Laravel locations. Create folders only when real files form a useful group, as described in the skill.
- Keep pricing, stock checks, promotions, and order rules in Laravel. Verify affected callers when editing a shared pattern.
