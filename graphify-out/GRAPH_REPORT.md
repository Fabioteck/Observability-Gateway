# Graph Report - observability-gateway  (2026-10-16)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 204 nodes · 237 edges · 25 communities (7 shown, 18 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Illuminate\Database\Schema\Blueprint
- composer.json
- User
- package.json
- bootstrap/app.php
- CollectMetricsCommand
- DashboardController.php
- scripts
- require-dev
- config
- AppServiceProvider
- TestCase
- DatabaseSeeder.php
- ExampleTest

## God Nodes (most connected - your core abstractions)
1. `scripts` - 9 edges
2. `User` - 8 edges
3. `require-dev` - 8 edges
4. `CollectMetricsCommand` - 7 edges
5. `RecordGatewayClick` - 6 edges
6. `AppServiceProvider` - 5 edges
7. `UserFactory` - 5 edges
8. `DashboardController` - 5 edges
9. `config` - 5 edges
10. `TestCase` - 4 edges

## Surprising Connections (you probably didn't know these)
- `ExampleTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/ExampleTest.php → tests/TestCase.php
- `GatewayController` --inherits--> `Controller`  [EXTRACTED]
  app/Domain/Gateway/Controllers/GatewayController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (25 total, 18 thin omitted)

### Community 0 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+2 more)

### Community 1 - "composer.json"
Cohesion: 0.08
Nodes (23): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+15 more)

### Community 3 - "package.json"
Cohesion: 0.10
Nodes (20): devDependencies, concurrently, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, vite, optionalDependencies, @laravel/multiplex (+12 more)

### Community 4 - "bootstrap/app.php"
Cohesion: 0.14
Nodes (6): GatewayController, RecordGatewayClick, Controller, {closure#1}(), {closure#2}(), {closure#3}()

### Community 7 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 8 - "require-dev"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 9 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

## Knowledge Gaps
- **3 isolated node(s):** `concurrently`, `@laravel/multiplex`, `tailwindcss`
  These have ≤1 connection - possible missing edges. (Counts symbols only; 99 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **18 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `scripts` to `composer.json`?**
  _High betweenness centrality (0.017) - this node is a cross-community bridge._
- **What connects `concurrently`, `@laravel/multiplex`, `tailwindcss` to the rest of the system?**
  _3 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.11904761904761904 - nodes in this community are weakly interconnected._
- **Why does `require-dev` connect `require-dev` to `composer.json`?**
  _High betweenness centrality (0.015) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `config` connect `config` to `composer.json`?**
  _High betweenness centrality (0.013) - this node is a cross-community bridge._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.11688311688311688 - nodes in this community are weakly interconnected._