# Live WordPress E2E execution contract

The live E2E workflow must execute the verifier script itself. The `wpcli` service in `docker-compose.test.yml` declares an entrypoint of `bash -lc`. Do not append an additional bare `bash` command after the service name while leaving that entrypoint unchanged: Docker then invokes the login shell with `bash` as its command string, and the shell can exit successfully without running the verifier.

## Canonical CI invocation

```bash
docker compose -f docker-compose.test.yml run --rm --entrypoint bash wpcli -lc 'bash /scripts/wp-e2e-verify.sh'
```

The workflow must fail if this command returns non-zero. A successful job is not sufficient evidence by itself: inspect the job log and require the verifier's visible markers, including:

- `LIVE WP + WP-CLI E2E VERIFICATION SUITE`
- `[STEP 1/7]` through `[STEP 7/7]`
- OTP assertions beginning with `PASS:`
- `LIVE WP + WP-CLI VERIFICATION SUITE: 100% VERIFIED`

The test environment is disposable and isolated. Email delivery is intercepted by the OTP integration test; it does not verify external SMTP deliverability or the user's production WordPress site.
