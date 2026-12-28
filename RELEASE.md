# Login gateway 2026122800

Two-column TrueLearners login with configurable, optional photo carousel and testimonials, real Moodle issuer links, existing staff routing and the wide native-login fallback. Fixes invalid namespace syntax in the existing installer/upgrade files without replacing their task logic. Packages the component under the correct tlentry/ directory.

PHP 8.3 syntax and template-routing fixtures pass. Live Google, Clerk, Auth0/Okta and password sign-ins have not been exercised on staging. No production installation is included. Back up Moodle code/database/moodledata and retain native /login/index.php before a staged rollout.
