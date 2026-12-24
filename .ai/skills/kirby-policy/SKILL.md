---
name: kirby-policy
description: "How to show or hide parts of the Kirby CMS Panel by user role with the beebmx/kirby-policy plugin. Use when hiding Panel tabs, columns, sections or fields from a role, creating or editing *.policy.yml blueprints, using the policy property, setting the beebmx.policy.suffix or beebmx.policy.excluded options, deciding between a policy and Kirby's own role permissions or blueprint options, testing what each role sees, or fixing a blueprint that isn't applied, a field or tab that is missing for a role, home.policy listed as a template, a Panel login that fails with 'Site::blueprint(): Return value must be of type', or errors like 'You are not allowed to change the ... field', 'is a policy file and cannot be used directly' or 'has no policy for the current user'."
---

# Kirby Policy

`beebmx/kirby-policy` adds a `policy` property to Kirby blueprints. An element with a policy only exists in the Panel for the roles in it; for the others, it's removed from the blueprint.

This skill describes version 2.1, for Kirby 4, 5 and 6 and PHP 8.4 or higher. Check the installed one with `composer show beebmx/kirby-policy`. Never edit the installed plugin (usually `site/plugins/kirby-policy`).

## Quick start

Name the file `<blueprint>.policy.yml` and add `policy` to what you want to restrict:

```yaml
# site/blueprints/pages/home.policy.yml
title: Home

fields:
  text:
    type: textarea
  notes:
    label: Internal notes
    type: textarea
    policy: admin
  summary:
    type: text
    policy:
      - admin
      - editor
```

It's the blueprint of the `home` template, as `home.yml` would be. The rest of the file is a normal Kirby blueprint.

## When to use it

| To decide                                                              | Use                                              |
|:-----------------------------------------------------------------------|:-------------------------------------------------|
| Which tabs, columns, sections and fields a role sees                   | A policy                                         |
| Who can create, delete, publish or change something of a page or file  | `options` of the blueprint, with a value per role |
| What a role can do in the whole site, or which Panel areas it has      | `permissions` in `users/<role>.yml`              |
| Who can open a page or read its content                                | Kirby permissions and your own code. Never a policy |

```yaml
# Kirby's own way to restrict an action by role. It works in a policy file too
options:
  delete:
    admin: true
    '*': false
```

Hiding a `pages` or `files` section only removes the list. The role can still open and edit those pages through their URL if its permissions allow it.

## Files

| File                                       | Blueprint of                                       |
|:-------------------------------------------|:---------------------------------------------------|
| `site/blueprints/pages/home.policy.yml`    | Pages with the `home` template                     |
| `site/blueprints/files/image.policy.yml`   | Files with the `image` template                    |
| `site/blueprints/tabs/seo.policy.yml`      | `tabs/seo`, to reuse. The same for `fields`, `sections` and `blocks`: see [references/reusable-blueprints.md](references/reusable-blueprints.md) |
| `site/blueprints/pages/privacy-policy.yml` | A regular blueprint: the suffix needs the dot      |

- **`policy` only works in files with the suffix.** In `home.yml` it does nothing, and every role sees the element.
- **Rename the file, don't copy it.** If `home.yml` and `home.policy.yml` both exist, Kirby uses `home.yml` and every role sees all of it.
- Always refer to the blueprint without the suffix: `template: home`, `extends: tabs/seo`.
- Only the `blueprints` directory of the project is read, not the blueprints that other plugins register.

### Site, defaults and users

- **`site.policy.yml`, `pages/default.policy.yml` and `files/default.policy.yml` need version 2.1.0 or higher.** In 2.0.0, `site.policy.yml` breaks the Panel login (`Site::blueprint(): Return value must be of type ...SiteBlueprint, null returned`), and the defaults throw `The blueprint "pages/default" has no policy for the current user` for visitors. With 2.0.0, update the plugin or keep those files regular.
- With nobody logged in, or for users without Panel access, they fall back to the blueprint that they replace, the one of Kirby.
- **`users/*.policy.yml` is never registered as a blueprint**, whatever the options say, because Kirby needs the roles to know the user. It only adds a useless role called `editor.policy`. Use `users/editor.yml`.

## The `policy` property

| Value                                      | Who sees the element                                    |
|:-------------------------------------------|:--------------------------------------------------------|
| `policy: admin`                            | That role                                               |
| `policy: [admin, editor]`, or a list       | Those roles                                             |
| `policy:`, `policy: ''`, `policy: []`      | Nobody, not even admins                                 |
| `policy: true`, a number, or a map         | Everyone: it isn't a policy                             |

- Use the name of the role, which is its file name in `blueprints/users`. It's case-sensitive.
- `'*'` and `"admin, editor"` are read as the name of a role, so they hide the element from everyone.
- **Admins have no special treatment.** With `policy: editor`, an admin doesn't see the element. Add `admin` to the list.
- There is no way to exclude a role: list all the ones that can see it.

### Where it works

In any element of the file: tabs, columns, sections, fields, fields inside `structure`, `object` or `group`, and fieldsets of `blocks` and `layout` defined in the same file. Policies can be nested: the role must be in all of them.

At the top of the file, a policy removes `tabs`, `columns`, `sections` and `fields` for the other roles, and keeps the settings (`title`, `options`, `status`...):

```yaml
title: Settings
policy: admin

options:
  delete: false

fields:
  key:
    type: text
```

### Never on settings

A policy removes the whole element, and Kirby then uses its default, which is usually **less** restrictive:

```yaml
# Wrong: only admins get "delete: false". Everyone else can delete the page
options:
  policy: admin
  delete: false
```

The same happens with `required`, `disabled` or any other setting. Put the policy on a tab, a column, a section or a field.

### Names that collide

A field named `policy` is safe when it's written with its properties. But **any `policy` key with a text, a list or nothing is a policy**, so these break:

```yaml
fields:
  # Hides ALL the fields
  policy: fields/policy

  # Removes all the options
  document:
    type: select
    options:
      policy: Privacy policy
      terms: Terms

  # Removes the condition, so the field always shows
  extra:
    type: text
    when:
      policy: privacy
```

Write `extends: fields/policy` inside the field, use a list of options with `value` and `text`, and rename a field that is used in a `when`.

### Elements left empty

An element that only contained hidden elements is removed. If it has something else, like a `label` or a `width`, it stays and the role sees an empty tab or column. Put the policy on the parent too:

```yaml
tabs:
  seo:
    label: SEO
    # Without this one, editors see an empty SEO tab
    policy: admin
    fields:
      robots:
        type: text
        policy: admin
```

## Who gets what

| User                                                  | Blueprint                                               |
|:------------------------------------------------------|:--------------------------------------------------------|
| A role in the policy                                  | With the element                                        |
| A role that isn't in the policy                       | Without the element                                     |
| Nobody logged in                                      | The one that the file replaces, if Kirby or a plugin has it. If not, `pages/default` or `files/default` |
| A role without Panel access (`access.panel: false`)   | The same as nobody                                      |
| `$kirby->impersonate('kirby')`                        | That of the `admin` role, and it can change every field |

So in the front end **`$page->blueprint()` is not the one of the page for visitors**. Don't use it in templates to get labels, options or fields of a policy blueprint. The content isn't affected: `$page->notes()` works for everyone.

## Security

A policy hides things in the Panel. It doesn't make content private.

**Protected:** a role that can't see a field can't change it with `$page->update()`, in the Panel or through the API, nor give it a value when it creates a page or a file. It gets a `PermissionException`: `You are not allowed to change the "notes" field`.

The spelling of the name doesn't matter: `internalNotes` and `internalnotes`, or `published_on` and `published-on`, are the same field. **In 2.0.0 it does**, and a hidden field with uppercase letters can be changed with `update()`, so update the plugin.

Fields hidden in a reusable file (`tabs/seo.policy.yml`) or in the blueprint of an `extends` are protected too. In 2.0.0 they aren't.

**Not protected:**

- **Reading.** Any user with access to the page can read its hidden fields through the API, and templates print them as always. Don't store secrets in them.
- **Subfields** of `structure`, `object`, `blocks` or `layout`. They're only hidden, so protect the whole field instead.
- **Users without Panel access.** Most of the time they get the default blueprint, so there is nothing to compare. Control them with `permissions`.
- **Lower-level methods**: `$page->save()` or, in Kirby 5 and 6, `$page->version()->update()`. They don't run the hooks of `update()`.

When it really matters who changes a value, add a check of your own in a `page.update:before` hook, or use Kirby's permissions.

## In the project's code

Code that runs as the logged-in user follows the same rules:

```php
// As an editor
$page->update(['text' => 'New']);     // Right
$page->update(['notes' => 'New']);    // PermissionException
```

Sending the value that is already stored is fine. This affects hooks, routes and plugins that write a field its user can't see, such as a `page.update:after` that fills `approved_by`. If the code decides the value, and not the user, write it as the super user:

```php
'hooks' => [
    'page.changeStatus:after' => function ($newPage) {
        kirby()->impersonate('kirby', fn () => $newPage->update([
            'published_on' => date('Y-m-d'),
        ]));
    },
],
```

- Use the closure: when it ends, the previous user is back.
- **Never pass user input** to an update as `kirby` without choosing the fields one by one. It skips the policies and all of Kirby's permissions.
- Scripts and commands have no user, so Kirby already needs `$kirby->impersonate('kirby')` in them.

## Template lists

Kirby lists every file in `blueprints/pages`, so a `pages` section (or a `pagelist` field) without templates offers `home` and `home.policy`. Choosing the second one fails with `The "home.policy" blueprint is a policy file and cannot be used directly`. Always set them:

```yaml
sections:
  subpages:
    type: pages
    templates:
      - home
      - article
```

In a `pagelist` field of Kirby 6, the property is `blueprints`.

## Options

| Option                   | Default  | Type                | Description                                             |
|:-------------------------|:---------|:--------------------|:--------------------------------------------------------|
| `beebmx.policy.suffix`   | `policy` | `string`            | Suffix of the files, without dots                       |
| `beebmx.policy.excluded` | `users`  | `string` or `array` | Directories to ignore, relative to `blueprints`         |

```php
// site/config/config.php
return [
    'beebmx.policy.suffix' => 'role',                     // home.role.yml
    'beebmx.policy.excluded' => ['users', 'pages/blog'],
];
```

- `'beebmx.policy' => ['suffix' => 'role']` works too. Don't use `'beebmx' => ['policy' => [...]]`: Kirby 5 and 6 ignore it.
- The suffix only changes the file names. The property is always `policy`.
- `excluded` replaces the default, so keep `users` in it.
- A policy file in an excluded directory isn't a blueprint at all: its pages use `pages/default`.
- Before 1.2.0 the prefix was `beebmx.kirby-policy`, which is ignored now.

## Multi-language

Nothing special is needed. Labels by language (`label: {en: Notes, de: Notizen}`) and translation keys work as always, and the policies are the same in every language. A hidden field is protected in each translation.

## Complete example

For Kirby 4 and 5. Kirby 6 also reads it:

```yaml
# site/blueprints/pages/article.policy.yml
title: Article

options:
  delete:
    admin: true
    '*': false

tabs:
  content:
    label: Content
    icon: text
    columns:
      main:
        width: 2/3
        sections:
          content:
            type: fields
            fields:
              text:
                label: Text
                type: textarea
              notes:
                label: Editorial notes
                type: textarea
                policy:
                  - admin
                  - editor
              sponsor:
                label: Sponsor
                type: text
                policy: admin
      sidebar:
        width: 1/3
        sections:
          files:
            type: files

  admin:
    label: Admin
    icon: settings
    policy: admin
    fields:
      tracking:
        label: Tracking ID
        type: text
```

The same with the field layout of Kirby 6, where `pagelist` and `filelist` replace the sections:

```yaml
# site/blueprints/pages/article.policy.yml
title: Article

options:
  delete:
    admin: true
    '*': false

tabs:
  content:
    label: Content
    icon: text
    columns:
      main:
        width: 2/3
        fields:
          text:
            label: Text
            type: textarea
          notes:
            label: Editorial notes
            type: textarea
            policy:
              - admin
              - editor
          sponsor:
            label: Sponsor
            type: text
            policy: admin
      sidebar:
        width: 1/3
        fields:
          files:
            type: filelist

  admin:
    label: Admin
    icon: settings
    policy: admin
    fields:
      tracking:
        label: Tracking ID
        type: text
      subpages:
        type: pagelist
        blueprints: article
```

An admin sees everything, an `editor` sees `text`, `notes` and the files, and any other role `text` and the files.

## Checking a policy

After every change, check each role, including one that isn't in any policy. Log in to the Panel as each of them, in different browsers or private windows, or print the fields that a role gets, in a script that loads Kirby:

```php
$kirby->impersonate('editor@example.com');

print_r(array_keys($kirby->page('blog/article')->blueprint()->fields()));
```

**Check one role per request.** Kirby keeps the blueprints in memory, so after a second `impersonate()` you still get those of the first user. For automated tests, read [references/testing.md](references/testing.md).

## Common mistakes

- **Every role sees everything:** the file doesn't have the suffix, or `home.yml` also exists.
- **The page has an empty or default blueprint:** nobody is logged in, the role has no Panel access, or the directory is excluded.
- **Kirby 4 or 5 fails to read the file:** a comment at the end of a line can confuse their YAML parser, for example with `Too many keys` when it has a colon and quotes. Write comments on their own line.
- **Admins don't see a field:** `admin` isn't in the policy.
- **An element is hidden from everyone:** the role is misspelled, has a different case, or the policy is empty.
- **All the fields disappear, or a select has no options:** something in there has the key `policy`. See [Names that collide](#names-that-collide).
- **A role can do more than before:** the policy is on a setting like `options`.
- **An inherited field is still visible after adding a policy to it:** see [references/reusable-blueprints.md](references/reusable-blueprints.md).
- **`You are not allowed to change the "..." field`:** the code writes a field that its user can't see. See [In the project's code](#in-the-projects-code).
- **`The "home.policy" blueprint is a policy file and cannot be used directly`:** use the name without the suffix, and set the templates of the section.
- **`Site::blueprint(): Return value must be of type ...`:** there is a `site.policy.yml` with version 2.0.0. See [Site, defaults and users](#site-defaults-and-users).
- **`The blueprint "..." has no policy for the current user`:** there is a `default.policy.yml` with version 2.0.0, or the code loads a policy blueprint directly without a logged-in user.
