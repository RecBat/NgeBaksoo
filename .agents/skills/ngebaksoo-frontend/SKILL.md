---
name: ngebaksoo-frontend
description: Use when planning, creating, reviewing, or changing NgeBaksoo storefront or seller admin pages, Blade components, shared styling, frontend behavior, or frontend file placement.
---

# NgeBaksoo frontend

Use Blade, plain CSS, vanilla JavaScript, and the existing Vite setup for the public storefront and seller admin. Read the relevant route, controller, and existing UI before making changes.

## Reuse on first use

1. Search the existing views, components, CSS, and JavaScript for the same responsibility. Extend an existing pattern when it supports the intended behavior.
2. Extract a shared unit in the same change when a second use is known or consistency matters across the public or seller interface, even with one caller today. For example, build the menu's quantity control so the cart and checkout can use its labels, bounds, and interaction behavior. Apply this rule to buttons, field errors, prices, status indicators, and order summaries.
3. Choose the smallest unit that owns the shared responsibility. Use Blade components for markup, CSS custom properties for shared colors, typography, spacing, and states, and named JavaScript modules or focused formatting code for shared behavior. Keep feature-specific composition with its view.
4. Give shared components explicit props, slots, and supported variants. Put accessibility behavior such as labeling, keyboard operation, and focus in the shared implementation wherever possible.

## Shared storefront and seller UI

- Use the same palette, typography, spacing, radii, focus styles, and semantic color roles in both interfaces. Load the shared styles through the existing Vite entry points.
- For seller screens, start with the existing Blade buttons, notices, field errors, dialogs, empty states, prices, and order summaries where the responsibility matches. Extend shared components through explicit props, slots, or variants. Extract any newly shared behavior on first use.
- Give the seller area a task-focused layout for order queues and inventory. Share the common document shell and UI primitives where applicable. Keep seller navigation and feature-specific tables, filters, and state transitions in their natural feature views.
- Represent status with text as well as color. Preserve the shared keyboard, focus, validation, and responsive behavior. Verify both storefront and seller callers when changing existing shared UI.
- Authorize seller reads and actions in Laravel. Blade conditions can reflect permissions in the interface.

## Laravel file layout

| Location | What belongs there |
| --- | --- |
| `routes/web.php`, `app/Http/Controllers/` | Web routes and controllers that prepare data for views. Follow the existing named routes and controller view names. |
| `resources/views/` | Page views named for the existing view calls, including `menu/index.blade.php`, `checkout/show.blade.php`, and `order/show.blade.php`. Place seller page views in `resources/views/admin/` as their routes are added. Keep a page-specific include alongside its page when extracting it improves readability. |
| `resources/views/components/` | Anonymous Blade components and templates for class-based components. Prefer anonymous components with `@props`, slots, and `$attributes` when the template is sufficient. Use a shared layout component such as `layout.blade.php` (`<x-layout>`) once several screens share the same shell or that reuse is planned. |
| `app/View/Components/` | PHP classes for Blade components that need meaningful presentation logic or dependencies. Laravel creates these with `php artisan make:component`. |
| `resources/css/`, `resources/js/` | Authored CSS and JavaScript. Keep the existing `resources/css/app.css` and `resources/js/app.js` Vite entry points and load them with `@vite` in the shared layout. Import additional source files through those entry points as needed. |
| `public/` | Files served directly, including the vendored Bootstrap assets already in the repository. |

Start with descriptive file names in the nearest conventional directory. Add a subdirectory when several existing or concurrently added files form a clear group and the grouping improves discovery. A single `cart-summary.blade.php` belongs directly in `components/`. When related components justify a group, use Blade's dot notation for nested components. Create directories when introducing their files.

## Shared color tokens

Use `resources/css/tokens.css` as the source of truth for color values. It is loaded through the existing `resources/css/app.css` Vite entry point.

- **Palette primitives** use `--palette-<color-name>[-<shade>]`. Keep the five supplied brand swatches as base values. Add named shades when a concrete state or surface needs one.
- **Semantic tokens** use `--color-<role>-<property>[-<state>]`. In component styles, use the semantic token that describes the role. Keep separate roles as aliases even when they currently share a palette value.
- **Component tokens** use `--<component>-<variant>-<property>[-<state>]` and stay with the component's styles. Introduce one when a component needs its own override or uses the same setting across several internal rules. Default it to a semantic token.

| Palette color | Shared use |
| --- | --- |
| Merah Sambal | Primary action fill and error text on Putih Mangkuk. Use the darker shade for primary-action hover. |
| Hijau Daun Bawang | Success background with Putih Mangkuk text. |
| Kuning Kuah | Warning background with Cokelat Tua text, including low-stock labels. |
| Cokelat Tua | Default text and the text and border of outlined secondary actions on Putih Mangkuk. |
| Putih Mangkuk | Page background and text on filled red actions and green success states. |

Keep status labels explicit so the meaning survives without color. When adding a token pairing, verify at least 4.5:1 for normal text and 3:1 for visual information required to identify controls or their states, where WCAG 2.2 requires it. Check the rendered foreground and adjacent background for each state.

## Laravel integration

- Use named routes via `route()`, Blade's `@csrf` and `@method` for forms as applicable, and `old()` and `@error` for Laravel validation feedback. Keep native form submissions as the baseline and add JavaScript where it improves the interaction.
- Pass prepared values into views. Keep pricing, stock checks, promotions, and order rules in the existing Laravel application logic. Reuse built-in formatting where it meets the requirement and centralize display conventions shared by storefront and seller views.
- Review touched views and nearby callers for duplicated patterns. Verify affected callers and the states changed by any shared component, including validation and keyboard interaction where applicable.
