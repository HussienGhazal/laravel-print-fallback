# Engineering Decisions (`DECISIONS.md`)

Concise notes explaining the trade-offs behind `laravel-print-fallback`.

## ADR-1: Always Set `stream_set_timeout()` + Handle Partial Writes in `RawTcp9100Driver`

- **Problem:** `fsockopen(..., $timeout)` only enforces a timeout during the TCP handshake. If a printer accepts the socket and stalls mid-job, `fwrite()` can hang the PHP worker until process timeout. Likewise, a single `fwrite()` may write fewer bytes than requested or fail without throwing.
- **Decision:** Explicitly apply `stream_set_timeout($stream, $ioTimeout)`, stream PDF bytes in 8 KB chunks (avoiding loading huge PDFs into memory via `file_get_contents()`), and loop in `writeAll()` checking `timed_out`, `false`, and `0` returns.
- **Trade-off:** Slightly more code than a one-liner `fwrite()`, in exchange for predictable worker behavior and lower peak memory.

## ADR-2: Sanitize `@PJL` Job Names and Pass `--` Before File Paths in `lp`

- **Problem:** Unsanitized job names containing quotes or CRLF can inject extra `@PJL` commands. Passing arbitrary filenames directly to `lp` without `--` allows a filename starting with `-` to be interpreted as an option flag.
- **Decision:** Strip characters outside `[A-Za-z0-9._ -]` in `PjlPayloadBuilder::sanitizeJobName()`, and build `CupsSpoolerDriver` commands strictly as argument arrays (zero shell interpolation) with an explicit `--` terminator immediately before `$pdfPath`.
- **Trade-off:** Restricts punctuation inside printer job labels; completely removes command/option injection paths.

## ADR-3: Return a Structured Fallback Directive Instead of Throwing on LAN Failure

- **Problem:** When the same codebase runs on a cloud server, failing TCP `9100` or missing `lp` is expected behavior, not an application crash.
- **Decision:** `PrintRouter::route()` records each driver failure as an immutable `AttemptRecord` and returns `PrintResult(ok: true, driver: 'browser_fallback', fallbackAction: 'browser_iframe', attempts: [...])`.
- **Trade-off:** Callers must inspect `fallbackAction` (or `driver`) to decide whether to stream the PDF to the browser — keeping audit visibility intact without swallowing diagnostics.

## ADR-4: Revoke Blob URLs and Replace Previous Hidden `<iframe>` on Client Fallback

- **Problem:** Repeatedly appending hidden iframes with `URL.createObjectURL(blob)` without cleanup leaks memory in long-lived POS/dashboard browser tabs.
- **Decision:** Remove any existing iframe with the same DOM id before appending a new one, attach a `once` `afterprint` listener calling `URL.revokeObjectURL()` and `iframe.remove()`, and back it up with a fallback timer in case a browser does not fire `afterprint`.
- **Trade-off:** A long-open print dialog exceeding the fallback delay (default `60s`) needs a generous timeout; 60 seconds balances cleanup safety with normal user behavior.

## ADR-5: Include First-Class Simulation Mode

- **Problem:** Testing print workflows during CI or local development shouldn't require physical hardware or waste paper.
- **Decision:** `SimulationDriver` validates file readability, computes byte size and SHA-256 checksum, and returns full job metadata through the exact same `PrintRouter` interface.
