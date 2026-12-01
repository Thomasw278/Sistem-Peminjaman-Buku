# Graph Report - SPBuku  (2026-11-29)

## Corpus Check
- Corpus is ~10,421 words - fits in a single context window. You may not need a graph.

## Summary
- 163 nodes · 178 edges · 24 communities (6 shown, 18 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Composer Metadata
- NPM Frontend Deps
- Database Migrations
- User Model & Auth
- Composer Scripts
- App Bootstrap
- Composer Config
- Service Providers
- Feature Tests
- Database Seeder
- PHP Requirements
- Unit Tests
- Base Controller

## God Nodes (most connected - your core abstractions)
1. `scripts` - 9 edges
2. `User` - 8 edges
3. `require-dev` - 8 edges
4. `AppServiceProvider` - 5 edges
5. `config` - 5 edges
6. `UserFactory` - 5 edges
7. `require` - 4 edges
8. `psr-4` - 4 edges
9. `DatabaseSeeder` - 4 edges
10. `TestCase` - 4 edges

## Surprising Connections (you probably didn't know these)
- `ExampleTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/ExampleTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (24 total, 18 thin omitted)

### Community 0 - "Composer Metadata"
Cohesion: 0.07
Nodes (27): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+19 more)

### Community 1 - "NPM Frontend Deps"
Cohesion: 0.12
Nodes (19): devDependencies, axios@^1.11.0, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^7.0.7, private (+11 more)

### Community 2 - "Database Migrations"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 4 - "Composer Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 6 - "Composer Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 12 - "PHP Requirements"
Cohesion: 0.50
Nodes (4): require, laravel/framework, laravel/tinker, php

## Knowledge Gaps
- **18 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `Composer Scripts` to `Composer Metadata`?**
  _High betweenness centrality (0.026) - this node is a cross-community bridge._
- **Should `Composer Metadata` be split into smaller, more focused modules?**
  _Cohesion score 0.07142857142857142 - nodes in this community are weakly interconnected._
- **Why does `config` connect `Composer Config` to `Composer Metadata`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `NPM Frontend Deps` be split into smaller, more focused modules?**
  _Cohesion score 0.11857707509881422 - nodes in this community are weakly interconnected._