# Simple Recipe Site

This is a simple recipe site using javascript and php. It is small, simple and fast with very basic search and tag implementation. Any new or updated recipes also get flagged using the created or updated dates. It works relatively nicely for me on both desktop and mobile.

One external library is used - parsedown.php from [parsedown.org](https://parsedown.org) which is included in the vendor folder.

Recipes are stored in the [recipes](./recipes/) folder markdown format, and any image associated with the recipe has the same filename with a .jpg or .png extension, and is stored in the [images](./images/) folder.

Sample Screenshot of the index:
![Sample Screenshot of the index](./images/index.png)

Sample screenshot of a recipe:
![Sample Screenshot of a recipe](./images/recipe.png)

The recipe format is as follows:

The first part of each markdown file is stored as YAML metadata and then the recipe details follow below. See examples in the [recipes](./recipes/) folder.

```text
---
created: 2025-06-11
updated: 2025-06-11
tags: [tag1, tag2, tag3]
---


# Title

recipe title

## info

prep time, number of servings etc goes here

## ingredients

* __1__  ingredient 1
* __1__  ingredient 2
* __¼__  ingredient 3

## steps

1. Recipe steps go here
2. ...
3. ...

## notes

* Any additional notes go here

```
