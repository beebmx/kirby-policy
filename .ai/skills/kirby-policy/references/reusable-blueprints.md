# Reusable blueprints and `extends`

Each file is filtered on its own, by its own suffix, **before** Kirby joins it with the others. Everything below follows from that.

## Policies inside a reusable blueprint

They only work if that file has the suffix. The file that includes it can be regular or a policy:

```yaml
# site/blueprints/tabs/seo.policy.yml
label: SEO
fields:
  description:
    type: textarea
  robots:
    type: text
    policy: admin
```

```yaml
# site/blueprints/pages/article.yml
title: Article
tabs:
  content:
    label: Content
    fields:
      text:
        type: textarea
  seo: tabs/seo
```

It works the same for `fields`, `sections`, `blocks` and whole pages (`extends: pages/base`).

If `tabs/seo.yml` has no suffix, its policies do nothing, even when a policy file includes it.

The hidden fields are protected against changes in all these cases. **In 2.0.0 they aren't**: `$page->update()` accepts them, so update the plugin.

## A policy on the whole reusable blueprint

Put it where you include it, in the policy file of the page. The role loses the element and can't change its fields:

```yaml
# site/blueprints/pages/article.policy.yml
title: Article
tabs:
  content:
    label: Content
    fields:
      text:
        type: textarea
      code:
        extends: fields/code
        policy: admin
  seo:
    extends: tabs/seo
    policy: admin
```

Don't put it at the top of the reusable file. There it only removes `tabs`, `columns`, `sections` and `fields`, and keeps the rest:

| Top-level `policy: admin` in | What the other roles see            |
|:-----------------------------|:------------------------------------|
| `fields/code.policy.yml`     | The field, as if it had no policy   |
| `tabs/seo.policy.yml`        | An empty tab                        |

## Inherited elements

A policy can't hide something that comes from the `extends` of its parent. It removes the change, and the original stays:

```yaml
# site/blueprints/pages/article.policy.yml
extends: pages/base
fields:
  # Wrong, every role still sees the "text" of pages/base
  text:
    policy: admin
```

Move the policy to the base (`pages/base.policy.yml`), or take the field out of the base and define it here.

## Blueprints of other plugins

- A `policy` in a blueprint that a plugin registers does nothing.
- A policy file replaces the blueprint of the same name that a plugin or Kirby registers. It doesn't extend it, so write it complete. Visitors and users without Panel access still get the original one.
- To restrict a field, section or tab of a plugin, include it with `extends` and `policy`, as above.

## Blocks

Fieldsets written in the policy file of the page accept policies, on the fieldset and on its fields:

```yaml
fields:
  blocks:
    type: blocks
    fieldsets:
      heading: true
      html:
        name: HTML
        policy: admin
        fields:
          code:
            type: textarea
      quote:
        extends: blocks/quote
        policy: admin
```

A list (`fieldsets: [heading, text]`) has no place for a policy. For the fields of a block in its own file, use `blocks/card.policy.yml`.
