# TrueLearners Moodle Login Gateway

This repository is the home of the TrueLearners Moodle 4.5 local plugin, `local_tlentry`.

## Current status

- GitHub Actions release packaging workflow added at `.github/workflows/release.yml`.
- The verified starting point is the supplied 1.7.1 production hotfix ZIP.
- The redesigned login UI is not yet implemented or released. Do not install a development build on production.

## Target login experience

- Student / Family: Google, Microsoft, and original Moodle username/password login.
- Tutor / Staff: preserve the configured Auth0 → Okta route.
- Main gateway: prominent, full-width horizontal **Login the old way** fallback.
- Side panel: admin-managed photo carousel and optional testimonials that are completely omitted when disabled.

## Releases

Push a version tag such as `v1.8.0`. The workflow validates the Moodle plugin structure, runs PHP syntax checks, creates an installable ZIP from `local_tlentry/`, checks the archive, and attaches it to the GitHub Release.

## Production safety

PHP lint and ZIP integrity are not end-to-end authentication tests. Test on staging Moodle 4.5 with the actual Google, Clerk, and Auth0/Okta issuer configuration before production use. Never commit API keys, OAuth client secrets, tokens, or real user data.
