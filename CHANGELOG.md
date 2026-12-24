# Changelog

All notable changes to `Kirby Policy` will be documented in this file.

## 2.1.0 - 2026-12-24

- Added an AI skill for the package in `.ai/skills/kirby-policy`
- Fixed a `site.policy.yml` breaking the Panel login
- Policy files that replace a blueprint of Kirby or another plugin (e.g. `site` or `pages/default`) fall back to it when nobody is logged in or the user has no Panel access
- Fixed fields hidden by a policy that could be changed or created with uppercase letters or another spelling of their name (e.g. `internalNotes`, or `published-on` for `published_on`)
- Fixed fields hidden in a reusable policy file (e.g. `tabs/seo.policy.yml`) or in an extended blueprint that could be changed or created
- Fixed fields blocked for every role when a blueprint exists with and without the suffix
- Fixed the Kirby 4 jobs of GitHub Actions, blocked by the security advisories of `phpmailer`

## 2.0.0 - 2026-11-28

- Added support for Kirby@6.x while retaining Kirby@4.x and Kirby@5.x compatibility
- Added support for PHP 8.5 and 8.6
- Raised the minimum PHP version to 8.4
- Upgrade to pest@5.x
- Upgrade getkirby/composer-installer to 1.2.1+
- Removed `spatie/ray` from the development dependencies
- Added Kirby compatibility (`extra.kirby.compatible`) to `composer.json`
- Added a compatibility table to the README
- Fixed nested policies being skipped inside allowed parent elements
- Fixed boolean and numeric blueprint values being converted to strings when filtering policies
- Fixed roles being loaded before other plugins register their permissions, which triggered Kirby's "Setting undefined permission category" deprecation
- Fixed English Panel translations of other plugins showing raw translation keys when a user is logged in ([#1](https://github.com/beebmx/kirby-policy/issues/1))
- Policy blueprints are now registered in the `system.loadPlugins:after` hook
- Moved the plugin options and hooks to the `extensions` directory
- Added tests for field-based blueprints, scalar values, plugin loading, multi-language sites and the API protection
- Update GitHub Actions with code style checks and Kirby 4, 5 and 6 test jobs
- Policy blueprints are resolved only when Kirby needs them, for the user logged in at that moment
- Roles are taken from Kirby instead of being loaded again on every request
- Policy files in the `users` directory are no longer registered
- Fixed roles being matched loosely (e.g. `policy: [true]` matched every role)
- Fixed an empty `policy` breaking the Panel
- Fixed elements named `policy` (e.g. a field) being treated as a policy
- Fixed a top-level `policy` being ignored
- Fixed files ending with the suffix without a dot (e.g. `privacy-policy.yml`) being read as policies
- Fixed the `excluded` option not excluding anything when it is an array
- Fields hidden by a policy can't be created or changed through the API, except by the `kirby` super user
- Fixed empty blueprint values (e.g. `options: []`) being removed when filtering policies
- Policy files can't be used as templates or roles (e.g. `home.policy`)
- Fixed `phpunit.dist.xml` being included in the package

## 1.2.1 - 2025-08-20

- Fixed composer version

## 1.2.0 - 2025-08-20

- Update plugin prefix to `beebmx.policy`

## 1.1.0 - 2025-06-18

- Added support for Kirby@5.x
- Upgrade to pest@3.x
- Update github actions

## 1.0.6 - 2024-06-03

- Fixed options for kirby-policy

## 1.0.5 - 2024-05-30

- Fixed name in Kirby::plugin

## 1.0.4 - 2024-05-28

- Update README

## 1.0.3 - 2024-05-28

- Update logo size in README

## 1.0.2 - 2024-05-28

- Update GitHub Actions

## 1.0.1 - 2024-05-28

- Update composer
- Update README

## 1.0.0 - 2024-05-28

- Initial release
