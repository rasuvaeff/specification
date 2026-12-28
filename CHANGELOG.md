# Changelog

## Unreleased

- Psalm 7.46+ (`MissingTypeArguments` on parameter, return and property
  declarations): every `Specification` reference in `src/` docblocks names its
  type argument — `Specification<mixed>`, as every built-in spec already
  `@implements` — and `Specification[]` is spelled out as
  `array<int, Specification<mixed>>` (same shape). `OrSpecification::create()`
  passes its variadic through `array_values()`, a no-op on an int-keyed array,
  so Psalm sees the `array<int, …>` the constructor declares. Docblock only,
  no runtime change. One static tightening: a custom leaf declaring
  `@implements Specification<T>` with a `T` other than `mixed` now gets an
  `InvalidArgument` from `withSpecification()`, `withNot()`,
  `OrSpecification::create()` and `NotSpecification::create()`, where the bare
  name accepted it — those nodes hand a `SpecificationVisitor<mixed>` to their
  children, which such a leaf's `accept()` does not take.
- `SpecificationVisitor` declares its template as `@template-covariant T`: Psalm
  7.24 rejects passing a `SpecificationVisitor<bool>` or `<void>` where
  `<mixed>` is expected. Docblock only, no runtime change.
- Mutation testing now counts code the tests execute but do not name in `#[Covers]` (`infection --threads=max --with-uncovered`); the `PublicVisibility` mutator is off and default values in parameter lists are ignored. No `src/` changes.

## 1.4.0 — 2026-10-17

- **Added.** `InMemorySpecification::satisfies(Specification $specification,
  array $row): bool` — an in-memory interpreter for a specification (#40): a
  rule written once as a specification holds both in a query (the existing
  `QueryApplier`) and on a single row the read model already holds.
  Comparisons (`=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `in`, `not in`,
  `between`, `not between`, `is` / `is not` null) and AND, OR, NOT are
  supported; ordering, LIMIT and OFFSET are ignored (they do not filter).
  Verdicts are the SQL the package actually builds, guarded by a property
  test against real SQLite: type coercion as SQL compares (`'1'` against `1`
  agrees), a NULL row value is UNKNOWN and `NOT` of it stays unknown
  (three-valued logic), a NULL entry in an `in`/`not in` list is yiisoft/db's
  `IS NULL` / `IS NOT NULL` rendering, an empty `in` is `0=1` and an empty
  `not in` adds no condition. The `like` family, date values, raw SQL and raw
  OR conditions are refused with a `LogicException` naming what — as is a
  non-numeric string against a number, where SQL engines disagree on the
  coercion.

## 1.3.3 — 2026-09-13

### Fixed

- Reject unknown operators in direct `OrConditionSpecification` conditions
  instead of allowing SQL syntax to be injected through the operator position.
- `SpecificationBuilder::orWhere()` now keeps `ORDER BY`, `LIMIT` and `OFFSET`
  outside OR branches, and nested `orWhere()` / `notWhere()` callbacks retain
  the builder returned by the callback.
- `BETWEEN` values must be zero-based lists with exactly two elements, so
  malformed associative arrays fail during specification construction.
- `DateTimeInterface` values are passed through `yiisoft/db`'s timezone-aware
  `DateTimeValue` with six-digit fractional precision.
- Update the test adapter dependency to `rasuvaeff/property-testing-testo`
  `^0.10`.
- Direct `NOT` specifications now preserve nested `ORDER BY`, `LIMIT` and
  `OFFSET` modifiers, matching the existing `OR` behavior.
- Canonical three-element `LIKE` conditions in `OrConditionSpecification` now
  reject non-string patterns instead of passing malformed input to the query
  builder.
- Track `build/.gitkeep` so coverage and other build outputs have a directory
  in fresh checkouts.
- Document the public `OrderBySpecification` and `LimitSpecification` classes.

## 1.3.1 — 2026-09-13

### Fixed

- An OR condition written as `['is', value]` / `['is not', value]` (or handed
  to `OrConditionSpecification` as `['is', column, value]`) was passed to
  yiisoft/db verbatim and rendered `col IS 'value'` — a syntax error on MySQL
  and PostgreSQL that SQLite alone accepts. The OR path now maps `is` / `is not`
  to `=` / `!=` exactly as `visitComparison()` does: a `null` operand still
  renders `IS NULL` / `IS NOT NULL`, any other operand a plain equality (#34).

## 1.3.0 — 2026-09-13

### Fixed

- Renaming a colliding raw placeholder also rewrote every sibling it was a
  prefix of: `:sort` → `:sort_0` turned `:sort_max` into `:sort_0_max`, which
  nothing bound, and the query failed with `column index out of range`. The
  rename now replaces whole `:name` tokens only, in one pass (#30).
- Two `RawSpecification`s reusing one placeholder name under a single
  `CompositeSpecification` overwrote each other's value, so `a AND b` selected
  a different row set than `b AND a`. `visitRaw()` now routes its params
  through the same remap as NOT/OR: the second leaf binds `:name_0`. As a
  consequence `getParams()` keys of raw leaves are always colon-prefixed
  (`['age' => 18]` is bound as `':age'`); positional `?` params keep their
  integer keys instead of being turned into a `:0` name (#31).

## 1.2.0 — 2026-09-12

### Fixed

- `startsWith()`, `endsWith()` and `contains()` searched for a literal `%`:
  yiisoft/db ≥ 2.0 escapes the LIKE value and wraps it in `%…%` unless told
  otherwise, so the wildcard the factory added was escaped. The three helpers
  now hand a clean string to the builder with `mode: LikeMode::StartsWith`
  / `EndsWith` / `Contains`, and `like()` / `notLike()` send the pattern
  verbatim (`mode: Custom`, `escape: false`) — also for a `['like', col,
  pattern]` entry of `withOrCondition()`. `ilike` / `not ilike` no longer
  render a verbatim `ILIKE` (a syntax error outside PostgreSQL): they are
  `LIKE` with `caseSensitive: false`. New `LikeMatch` enum,
  `ComparisonSpecification::getLikeMatch()` and an optional `$likeMatch`
  argument on the constructor, `CompositeSpecification::withComparison()`
  and `SpecificationBuilder::where()`. A custom visitor that reads
  `getValue()` of a `startsWith()` / `endsWith()` / `contains()` specification
  now gets the bare string and must honour `getLikeMatch()` (#27).

### Changed

- Add a `zizmor` GitHub Actions security audit workflow and skip heavy CI jobs on irrelevant changes via a path-aware gate.

## 1.1.0 — 2026-07-25

- Ship an AI agent skill (`resources/skills/rasuvaeff-specification/SKILL.md`
  + `extra.skills` in composer.json): projects using the `llm/skills` Composer
  plugin get the skill synced into `.agents/skills/` automatically on install.
- Bump dev dependency `rasuvaeff/property-testing` to `^2.6`.

## 1.0.2 — 2026-06-30

- Add `/benchmarks` and `/Makefile` to `.gitattributes` export-ignore.

## 1.0.1 — 2026-06-26

- Migrate tests from PHPUnit to Testo (testo/testo + testo/bridge-infection + testo/bench).

## 1.0.0 — 2026-05-30

Initial release.
