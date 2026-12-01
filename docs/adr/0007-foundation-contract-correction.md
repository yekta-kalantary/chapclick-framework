# ADR 0007 — Resolve PageDefinition getter/setter collision

Status: proposed in Phase 01 PR (pre-release contract correction).

Context: draft 1 required PageDefinition::capability(): string and PageDefinition::settingsVersion(): int, but also required Page to implement that interface and expose capability(string): self and settingsVersion(int): self. PHP does not overload methods by arity or return type; the signatures cannot implement the same contract.

Decision: preserve the fluent setter names and Runtime::registerModule signature. Rename the PageDefinition getters to getCapability(): string and getSettingsVersion(): int. Keep id() and toSchema(). Page remains a mutable builder; validated snapshots are immutable. Registration opens only during chapclick/register and closes before the freeze notification. Document that chapclick/ready receives Runtime. Phase 01 accepts empty node lists only; nonempty schemas require Phase 03.

Alternatives: rename setters (changes consumer ergonomics), add build() and a separate object (changes all consumer calls), union-return getter/setters (weakens types and interface compatibility).

Consequences: no released consumer is affected; update draft API, tests and demos in one PR. External implementers must use new getters. Keep the candidate under review before promising stable API compatibility.
