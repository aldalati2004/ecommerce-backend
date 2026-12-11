# Phase 02 dependency audit

Composer's locked advisory database was queried before and after the targeted update. The baseline contained 52 advisories across nine packages, with five high, 39 medium, eight low and zero critical. The final advisory list was empty. The standard strict Composer audit still exits with status 1 for the abandoned package. CI applies the temporary exception below.

## Compatible package updates

| Package | Previous lock | Current lock | Result |
| --- | --- | --- | --- |
| `guzzlehttp/guzzle` | 8.2.0 | 8.6.4 | 5 advisories cleared |
| `guzzlehttp/promises` | 3.0.2 | 3.2.0 | Required by targeted resolution |
| `guzzlehttp/psr7` | 3.1.0 | 3.6.1 | Required by targeted resolution |
| `laravel/framework` | v13.30.1 | v13.46.0 | 29 advisories cleared |
| `laravel/prompts` | v0.3.24 | v0.3.29 | Required by targeted resolution |
| `league/commonmark` | 2.10.1 | 2.10.2 | 2 advisories cleared |
| `nesbot/carbon` | 3.13.2 | 3.15.2 | 2 advisories cleared |
| `symfony/http-foundation` | v8.1.6 | v8.1.12 | 6 advisories cleared |
| `symfony/http-kernel` | v8.1.6 | v8.1.12 | 2 advisories cleared |
| `symfony/mailer` | v8.1.5 | v8.1.12 | 2 advisories cleared |
| `symfony/mime` | v8.1.6 | v8.1.12 | 1 advisories cleared |
| `symfony/polyfill-time` | — | v1.42.0 | Required by targeted resolution |
| `symfony/routing` | v8.1.6 | v8.1.12 | 3 advisories cleared |

The dry run kept Laravel on major 13, Guzzle on major 8 and Symfony on major 8. Symfony HTTP Kernel 8.1.12 required HTTP Foundation 8.1.12. PHP 8.4.1 is the locked graph minimum. Sanctum, Spatie Permission, Spatie Query Builder, L5 Swagger, and the existing Swagger schema generation approach stayed on their previous locks.

During final audit policy verification on December 10, 2026, the live audit reported three advisories against `league/commonmark` 2.10.2. The gate blocked the audit. The lock was then updated to `league/commonmark` 2.10.9, the first patch that covers all three reports. Composer changed only that package. [GHSA-jj45-w5cj-2hc8](https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8) · [GHSA-h4px-59g8-q37c](https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c) · [GHSA-8q9g-2c37-97xp](https://github.com/thephpleague/commonmark/security/advisories/GHSA-8q9g-2c37-97xp)

## Application exposure and package scope

- `guzzlehttp/guzzle`. Transitive runtime dependency. HTTP integrations include verification/messaging and other provider clients. Exact reach is advisory-dependent. Locked parent requirements: `laravel/framework`, `resend/resend-php`, `saloonphp/saloon`.
- `laravel/framework`. Direct runtime dependency. HTTP input, validation, request routing, and framework services are used throughout the API. Locked parent requirements: direct.
- `league/commonmark`. Transitive runtime dependency used by framework Markdown support. No public arbitrary Markdown renderer was identified in the audited routes. Locked parent requirements: `laravel/framework`.
- `nesbot/carbon`. Transitive runtime dependency. Timestamps and date handling are in use. Arbitrary interval or formatter input was not established. Locked parent requirements: `laravel/framework`.
- `symfony/http-foundation`. Transitive runtime HTTP request and response handling. Locked parent requirements: `fruitcake/php-cors`, `laravel/framework`, `symfony/http-kernel`.
- `symfony/http-kernel`. Transitive runtime HTTP kernel. Symfony Twig inline fragments were not identified in this Laravel/Blade project. Locked parent requirements: `laravel/framework`.
- `symfony/mailer`. Transitive runtime mail delivery, including new account and recovery mail. Locked parent requirements: `laravel/framework`.
- `symfony/mime`. Transitive runtime MIME formatting and email handling. Locked parent requirements: `laravel/framework`, `symfony/mailer`.
- `symfony/routing`. Transitive runtime route matching and URL generation. Locked parent requirements: `laravel/framework`.

## Advisory detail

Fixed floor refers to the installed major/minor line. The linked upstream record covers the complete affected ranges. All advisories below cleared against the new lock. HTTP and mail integration tests exercise the upgraded stack without live providers.

| Advisory | CVE or GHSA | Package | Severity | Affected versions | Fixed floor |
| --- | --- | --- | --- | --- | --- |
| [PKSA-3vmw-783p-b41f](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq) | GHSA-q8xj-qg45-4pvq | `guzzlehttp/guzzle` | low | `<7.17.4\|>=8.0.0,<8.6.4` | 8.6.4 |
| [PKSA-qbjw-g7cw-56zd](https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85) | GHSA-fhrc-5gm6-wm85 | `guzzlehttp/guzzle` | low | `>=7.3.0,<7.17.1\|>=8.0.0,<8.6.1` | 8.6.1 |
| [PKSA-kv5x-nfzp-zykx](https://github.com/guzzle/guzzle/security/advisories/GHSA-2g6w-c7gx-fxj8) | GHSA-2g6w-c7gx-fxj8 | `guzzlehttp/guzzle` | medium | `>=8.0.0,<8.5.5` | 8.5.5 |
| [PKSA-3rbx-zm6m-g9fw](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h) | GHSA-q8h8-pjjq-cq2h | `guzzlehttp/guzzle` | medium | `<7.16.5\|>=8.0.0,<8.5.4` | 8.5.4 |
| [PKSA-w3q2-571g-f8mk](https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35) | GHSA-gqx6-m769-3x35 | `guzzlehttp/guzzle` | low | `<7.16.3\|>=8.0.0,<8.5.2` | 8.5.2 |
| [PKSA-t3j2-z489-s8s7](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) | GHSA-4829-mfp9-g3rr | `laravel/framework` | medium | `>=13.0.0,<13.46.0\|<12.77.0` | 13.46.0 |
| [PKSA-3hwq-8887-7jyg](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) | GHSA-mgcq-m6gm-6rf9 | `laravel/framework` | medium | `<12.76.0\|>=13.0.0,<13.46.0` | 13.46.0 |
| [PKSA-5dj2-fd25-jhbd](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) | GHSA-95r9-r7qm-3h5q | `laravel/framework` | medium | `<12.76.0\|>=13.0.0,<13.46.0` | 13.46.0 |
| [PKSA-wc5q-4dzj-9kcd](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) | GHSA-584h-q53v-xhgf | `laravel/framework` | medium | `<12.76.0\|>=13.0.0,<13.46.0` | 13.46.0 |
| [PKSA-xdzw-wz88-g4fr](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) | GHSA-ghf7-h74p-xxrm | `laravel/framework` | medium | `<12.76.0\|>=13.0.0,<13.46.0` | 13.46.0 |
| [PKSA-h3t8-9js4-fnmt](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) | GHSA-fm9p-5jp3-v552 | `laravel/framework` | medium | `<12.76.0\|>=13.0.0,<13.46.0` | 13.46.0 |
| [PKSA-831d-m9yh-dqkh](https://github.com/laravel/framework/security/advisories/GHSA-58jq-583v-r2jw) | GHSA-58jq-583v-r2jw | `laravel/framework` | low | `>=13.0.0,<13.44.1\|>=12.14.1,<12.74.0` | 13.44.1 |
| [PKSA-d6ry-5qks-bts3](https://github.com/laravel/framework/security/advisories/GHSA-hr84-34m6-4g4j) | GHSA-hr84-34m6-4g4j | `laravel/framework` | medium | `>13.19.0,<13.45.0` | 13.45.0 |
| [PKSA-8xww-thk8-8pd2](https://github.com/laravel/framework/security/advisories/GHSA-c7rh-m4h3-jw44) | GHSA-c7rh-m4h3-jw44 | `laravel/framework` | medium | `<12.75.0\|>=13.0.0,<13.45.0` | 13.45.0 |
| [PKSA-72qz-99bg-gc1h](https://github.com/laravel/framework/security/advisories/GHSA-jrc9-gpx2-4p3r) | GHSA-jrc9-gpx2-4p3r | `laravel/framework` | medium | `<12.75.0\|>=13.0.0,<13.45.0` | 13.45.0 |
| [PKSA-9k58-88tz-n56v](https://github.com/laravel/framework/security/advisories/GHSA-w89r-9vfr-qfrm) | GHSA-w89r-9vfr-qfrm | `laravel/framework` | medium | `<12.75.0\|>=13.0.0,<13.45.0` | 13.45.0 |
| [PKSA-7567-ypy7-f3yn](https://github.com/laravel/framework/security/advisories/GHSA-c25c-x5r7-2v5m) | CVE-2026-142610 | `laravel/framework` | high | `<12.74.0\|>=13.0.0,<13.44.1` | 13.44.1 |
| [PKSA-sr9t-nhyt-2gqs](https://github.com/laravel/framework/security/advisories/GHSA-ch34-gjmh-c4hp) | CVE-2026-142637 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-16fm-tg19-kz9f](https://github.com/laravel/framework/security/advisories/GHSA-h84h-g58v-xg2h) | CVE-2026-142644 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-4zx3-v5y3-4kd2](https://github.com/laravel/framework/security/advisories/GHSA-hxc4-wvjf-r59p) | CVE-2026-142641 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-c3qv-pyjx-rn63](https://github.com/laravel/framework/security/advisories/GHSA-hv67-wfqj-w9xv) | CVE-2026-142642 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-zqv1-wb2k-m778](https://github.com/laravel/framework/security/advisories/GHSA-cgwv-q695-mj8g) | CVE-2026-142623 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-nrwf-drgv-dtyn](https://github.com/laravel/framework/security/advisories/GHSA-wwq3-m3j5-wv66) | CVE-2026-142643 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-3x2y-3rbt-8qtd](https://github.com/laravel/framework/security/advisories/GHSA-9966-43cq-4mpr) | CVE-2026-142638 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-zz6c-99qn-3hnd](https://github.com/laravel/framework/security/advisories/GHSA-5xc4-gpwg-p8wq) | CVE-2026-142626 | `laravel/framework` | low | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-2jm5-zg8t-gmsk](https://github.com/laravel/framework/security/advisories/GHSA-559m-v249-7qw2) | CVE-2026-142635 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-qvhs-ry2j-51w5](https://github.com/laravel/framework/security/advisories/GHSA-6pxv-c29g-cc5h) | CVE-2026-142634 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-nbbk-znnv-3y2b](https://github.com/laravel/framework/security/advisories/GHSA-cq3g-fj94-c8p3) | CVE-2026-142611 | `laravel/framework` | medium | `<12.73.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-ttj4-387d-f4dg](https://github.com/laravel/framework/security/advisories/GHSA-v5ch-g375-82r6) | CVE-2026-142645 | `laravel/framework` | medium | `<12.72.0\|>=13.0.0,<13.41.0` | 13.41.0 |
| [PKSA-z7tc-rpn4-1cc2](https://github.com/laravel/framework/security/advisories/GHSA-6rv8-qj5v-p8ch) | CVE-2026-142647 | `laravel/framework` | medium | `<12.72.0\|>=13.0.0,<13.41.0` | 13.41.0 |
| [PKSA-6gnv-zb3x-x4nv](https://github.com/laravel/framework/security/advisories/GHSA-f3ph-5p6j-34xr) | CVE-2026-142624 | `laravel/framework` | medium | `<12.72.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-xggw-63vc-6cjz](https://github.com/laravel/framework/security/advisories/GHSA-cvfq-f547-rv2g) | CVE-2026-142625 | `laravel/framework` | medium | `<12.72.0\|>=13.0.0,<13.43.0` | 13.43.0 |
| [PKSA-yxbx-3c9s-cjt9](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q) | CVE-2026-128083 | `laravel/framework` | low | `<12.71.0\|>=13.0.0,<13.40.0` | 13.40.0 |
| [PKSA-273f-gxck-7gpy](https://github.com/laravel/framework/security/advisories/GHSA-8h64-cpq2-9h2g) | CVE-2026-142612 | `laravel/framework` | high | `<12.74.0\|>=13.0.0,<13.38.0` | 13.38.0 |
| [PKSA-m2dq-1fhr-29b1](https://github.com/advisories/GHSA-97jj-33gv-5xf9) | GHSA-97jj-33gv-5xf9 | `league/commonmark` | medium | `>=1.3.0,<=2.10.1` | 2.10.2 |
| [PKSA-m4t9-vsgq-8khn](https://github.com/advisories/GHSA-3q6v-r5mr-hxv8) | GHSA-3q6v-r5mr-hxv8 | `league/commonmark` | high | `>=2.0.0,<=2.10.1` | 2.10.2 |
| [PKSA-f7y1-63y2-26n7](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-2v85-79j8-g549) | CVE-2026-141398 | `nesbot/carbon` | medium | `>=2.0.0,<=3.15.1` | 3.15.2 |
| [PKSA-4m8w-st5d-6d84](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5m4p-gmwq-gpww) | CVE-2026-140253 | `nesbot/carbon` | medium | `>=1.25.0,<=3.15.1` | 3.15.2 |
| [PKSA-nxjs-s6hn-vb6m](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q) | CVE-2026-121619 | `symfony/http-foundation` | medium | `>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-7b9s-mkdg-qfhs](https://symfony.com/cve-2026-133748) | CVE-2026-133748 | `symfony/http-foundation` | medium | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-qgp8-6q73-5w6n](https://symfony.com/cve-2026-135802) | CVE-2026-135802 | `symfony/http-foundation` | medium | `>=2.0.0,<2.1.0\|>=2.1.0,<2.2.0\|>=2.2.0,<2.3.0\|>=2.3.0,<2.4.0\|>=2.4.0,<2.5.0\|>=2.5.0,<2.6.0\|>=2.6.0,<2.7.0\|>=2.7.0,<2.8.0\|>=2.8.0,<3.0.0\|>=3.0.0,<3.1.0\|>=3.1.0,<3.2.0\|>=3.2.0,<3.3.0\|>=3.3.0,<3.4.0\|>=3.4.0,<4.0.0\|>=4.0.0,<4.1.0\|>=4.1.0,<4.2.0\|>=4.2.0,<4.3.0\|>=4.3.0,<4.4.0\|>=4.4.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-mfk7-7n9q-vfyt](https://symfony.com/cve-2026-135801) | CVE-2026-135801 | `symfony/http-foundation` | low | `>=5.4.50,<5.4.56\|>=6.4.29,<6.4.50\|>=7.3.7,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-24ph-xkrh-y79j](https://symfony.com/cve-2026-118514) | CVE-2026-118514 | `symfony/http-foundation` | medium | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-xmwy-rmx5-m7h4](https://symfony.com/cve-2026-108082) | CVE-2026-108082 | `symfony/http-foundation` | high | `>=5.4.1,<5.4.54\|>=6.0.1,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.46\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.19\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.7` | 8.1.7 |
| [PKSA-k1tg-4k6j-w4xf](https://symfony.com/cve-2026-133743) | CVE-2026-133743 | `symfony/http-kernel` | high | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12` | 8.1.12 |
| [PKSA-3gxv-7xhq-mgmz](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9) | CVE-2026-123339 | `symfony/http-kernel` | low | `>=2.8.44,<3.0.0\|>=3.4.14,<4.0.0\|>=4.0.14,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |
| [PKSA-vqxj-j8fm-1q3k](https://symfony.com/cve-2026-133751) | CVE-2026-133751 | `symfony/mailer` | medium | `>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12` | 8.1.12 |
| [PKSA-9r8k-3vgs-8f3v](https://symfony.com/cve-2026-133755) | CVE-2026-133755 | `symfony/mailer` | medium | `>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12` | 8.1.12 |
| [PKSA-wtxr-p26d-nn42](https://symfony.com/cve-2026-45070) | CVE-2026-45070 | `symfony/mime` | medium | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.55\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.49\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.22\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.10` | 8.1.10 |
| [PKSA-pbtx-4qgh-mmkh](https://symfony.com/cve-2026-133746) | CVE-2026-133746 | `symfony/routing` | medium | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12` | 8.1.12 |
| [PKSA-2vy6-qchn-f13r](https://symfony.com/cve-2026-133754) | CVE-2026-133754 | `symfony/routing` | medium | `>=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12` | 8.1.12 |
| [PKSA-y8c5-1b7f-r1gj](https://symfony.com/cve-2026-118516) | CVE-2026-118516 | `symfony/routing` | medium | `>=4.1.0,<4.2.0\|>=4.2.0,<4.3.0\|>=4.3.0,<4.4.0\|>=4.4.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11` | 8.1.11 |

## Abandoned dependency

L5 Swagger 8.6.0 directly requires `doctrine/annotations` and restricts `zircote/swagger-php` to 3.x or 4.x. Composer reported abandonment for the locked `doctrine/annotations` 2.0.2. The advisory report was empty.

| Temporary CI exception | Details |
| --- | --- |
| Package | `doctrine/annotations`, abandonment only |
| Owner | Backend maintainer `@aldalati2004` |
| Approved | December 10, 2026 |
| Review date | January 15, 2027 |
| Removal plan | Check the supported Swagger release lines for a version that removes Doctrine Annotations. If only a major upgrade meets that requirement, seek separate approval. After an approved update, verify Swagger generation, UI access, protected docs routes, and the SQLite and PostgreSQL suites. When the strict locked audit passes, remove the exception and restore strict abandonment enforcement. If the package is still required on the review date, record the review outcome and a new review date. |

CI runs `composer audit --locked --abandoned=report --format=json` and prints the complete report. The gate preserves Composer's failure status and rejects vulnerability advisories, including ignored advisories, and incomplete audits. It rejects any other abandoned package listed in the report or the lock file, including dev dependencies. The exception does not apply to advisories affecting Doctrine Annotations. [Composer policy documentation](https://getcomposer.org/doc/06-config.md#policy)

The [pre-merge review](../quality/phase-02-premerge.md#dependency-decision) records the original failed GitHub job and the final local verification.

Official release notes: [Laravel 13.46](https://github.com/laravel/framework/releases/tag/v13.46.0), [Symfony 8.1.12](https://github.com/symfony/symfony/releases/tag/v8.1.12), [Guzzle 8.6.4](https://github.com/guzzle/guzzle/releases/tag/8.6.4), [Carbon 3.15.2](https://github.com/briannesbitt/Carbon/releases/tag/3.15.2), [CommonMark 2.10.2](https://github.com/thephpleague/commonmark/releases/tag/2.10.2).
