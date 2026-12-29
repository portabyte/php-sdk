# Changelog

## Unreleased

- Add image origin management, transformed URLs, asynchronous jobs, presets, and usage reporting.
- Wait for very large uploads that are still processing when confirmed. `confirm()`, `upload()`, and `resume()` accept a `confirmTimeout` option and throw `UploadProcessingException` if processing outlasts it.

## 0.1.1 - 2026-10-03

- Cover complete file flows in the HTTP integration test.
- Accept valid empty JSON object responses from the upload gateway.
- Add `files->cancel()` for pending multipart sessions.
- Validate persisted multipart part state before resuming.
- Apply PSR-12 formatting and enforce it in CI.

## 0.1.0

- Initial published PHP SDK with upload, multipart resume, browser upload preparation, asset management, and delivery URL operations.
