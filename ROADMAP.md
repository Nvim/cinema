# DevOps Roadmap — Cinema Reservation App

## Phase 1: Foundation — Harden & Prepare

### 1.1 Environment & Secrets Management

- [x] Move all hardcoded credentials (`bdd_script.php` line 3-6, `docker-compose.yml` line 7-9) into a `.env` file
- [x] Add `.env` to `.gitignore`, provide `.env.example` as template
- [x] Remove `MYSQL_ALLOW_EMPTY_PASSWORD: 1` from `docker-compose.yml` — set a real root password
- [x] PHP reads env vars via `getenv()` or `$_ENV` instead of literals

### 1.2 Docker Hardening

- [x] Pin image tags: `mysql:8.0.32` instead of `mysql:latest`, `php:8.2.4-apache` is good
- [x] Add `HEALTHCHECK` instructions to all 3 compose services
- [x] Multi-stage Dockerfile: separate build stage (install Composer dependencies) from runtime
- [x] Run Apache as non-root user (`RUN useradd -m appuser` + `USER appuser`)
- [x] Add `.dockerignore` to exclude `.git`, `db/`, etc.

### 1.3 Dependency Management

- [x] Add `composer.json` for PHP (even if just for dev dependencies like PHPStan, PHPCS)
- [x] Add `package.json` for frontend JS assets (Swiper.js, Font Awesome) — stop loading from external CDNs in production

### 1.4 Git Hygiene

- [x] Add proper `.gitignore` (`.env`, `vendor/`, `node_modules/`, `.DS_Store`)
- [x] Enforce conventional commit messages (commitlint + husky)

---

## Phase 2: CI/CD Pipeline

### 2.1 GitHub Actions CI — On Pull Request

- [x] **PHP Lint:** `php -l` on all `.php` files to catch syntax errors
- [x] **PHPStan:** Static analysis on `app/include/` (functions.php, login_script.php, etc.) — level 5 to start
- [x] **PHPCS:** Enforce PSR-12 coding standard with `squizlabs/php_codesniffer`
- [x] **Composer audit:** `composer audit` to check for vulnerable PHP dependencies
- [x] **Docker build test:** Verify `docker build build/php/` succeeds
- [x] **DB integration test:** Spin up `db` + `www` containers, run a simple PHP script that verifies MySQL connection and that `cinema.sql` loads correctly

### 2.2 GitHub Actions CD — On Push to `main`

- [x] Build Docker images with tagged versions (`git sha` or semver)
- [x] Push images to Docker Hub or GitHub Container Registry (ghcr.io)
- [x] Deploy to staging server via SSH or docker context

---

## Phase 3: Security & Code Quality Analysis

### 3.1 SAST — Static Application Security Testing

- [ ] **PHPStan** (level 5+): Catches type errors in `functions.php`, detects unreachable paths in `login_script.php`/`signup_script.php`
- [ ] **SonarQube** (or SonarCloud): Run in CI, track: code smells, duplicate code (there's massive duplication in `cinema.php`/`ordermovie.php` with repeated cinema cards), security hotspots
- [ ] **PHP Codesniffer** with `phpcompatibility` ruleset: Ensure PHP 8.2 compatibility

### 3.2 DAST — Dynamic Application Security Testing

- [ ] **OWASP ZAP** baseline scan against the running container (port 8080): Tests for XSS in `login.php`/`signup.php` forms, CSRF absence, missing security headers
- [ ] **trivy** container scan on the built PHP image

### 3.3 Specific Vulnerabilities to Fix in This Codebase

- [ ] No Content-Security-Policy, X-Frame-Options, or other security headers — add via Apache `.htaccess` or PHP headers
- [ ] `phpinfo.php` exposes server info — remove or restrict to debug-only

### 3.4 Automated Security in CI

- [ ] **trivy** (image scan): `trivy image cinema-www:latest` in the pipeline
- [ ] **composer audit**: Check PHP dependency CVEs
- [ ] **npm audit**: Check JS dependency vulnerabilities once `package.json` exists
- [ ] GitHub **Dependabot**: Enable for both Composer and npm

---

## Phase 4: Supply Chain Security

### 4.1 Provenance & Integrity

- [ ] **Docker Build attestation:** Use `docker build` with `--provenance` flag; sign images with **cosign** and publish to ghcr.io with verifiable signatures
- [ ] **SBOM (Software Bill of Materials):** Generate with `syft` in CI: `syft cinema-www:latest -o spdx-json > sbom.json`; store as CI artifact

### 4.2 Dependency Scanning & Updates

- [ ] **composer audit** (built-in since Composer 2.2): Runs in CI on every push
- [ ] **npm audit** (once `package.json` is added)
- [ ] Pin all dependency versions in `composer.json` and `package.json` (no `^` or `~` ranges)
- [ ] **Renovate** bot: Enable on the repo to automatically create PRs for dependency updates (Composer, npm) and Docker base image tag bumps — configure `renovate.json` with grouping and auto-merge for patch versions

### 4.3 Container Supply Chain

- [ ] Base image pinning: Use `php:8.2.4-apache@sha256:<digest>` with hash verification
- [ ] **Renovate** Docker datasource: Auto-update pinned base image digests in the Dockerfile and `docker-compose.yml` service images (mysql, phpmyadmin)
- [ ] **trivy** filesystem scan on source code before build: `trivy fs .`
- [ ] **grype** scan the built image for OS-level CVEs (Debian packages in the PHP image)

---

## Phase 5: Logs & Monitoring

### 5.1 Structured Logging

- [x] Replace all `die()` / `exit()` with proper error logging using `error_log()` or Monolog (via Composer)
- [x] Log all authentication events (login success/failure, signup) with IP and timestamp
- [x] Log all reservation actions with user ID + séance ID
- [x] Log PHP errors to stdout for Docker collection (`error_log = /dev/stdout` in `php.ini`)

### 5.2 ELK / Loki Stack

- [x] Add a **Promtail** sidecar or fluentd container to `docker-compose.yml` to collect PHP Apache logs
- [x] Send to **Loki** (simpler than ELK for this project size) with Grafana as dashboard

### 5.3 Metrics & Alerting

- [x] **Prometheus** + **node_exporter** on the host: CPU, RAM, disk for the server
- [x] **mysqld_exporter**: MySQL metrics (connections, slow queries, replication lag)
- [x] **Apache exporter** or PHP-FPM metrics endpoint
- [x] **Alertmanager** rules:
  - [x] MySQL connection count > 80% of max
  - [x] PHP 5xx error rate > 5% over 5 minutes
  - [x] Disk usage > 85%
  - [x] Container restart count > 3 in 30 minutes

### 5.4 Dashboards (Grafana)

- [ ] Single dashboard with 4 panels:
  - [x] Request rate & error rate (4xx/5xx) from Apache access logs
  - [ ] MySQL query performance (slow queries, active connections)
  - [ ] Container health (restarts, CPU, memory per service)
  - [ ] Business metrics: reservations per day, signups per day (custom PHP metrics endpoint)

---

## Phase 6: Infrastructure as Code — Ansible + Terraform

### 6.1 Terraform — Cloud Provisioning

- [ ] Create a `terraform/` directory with:
  - [ ] `main.tf`: Provider config (AWS)
  - [ ] `network.tf`: VPC, subnet, security groups (allow 80/443 inbound, 3306 only from app)
  - [ ] `compute.tf`: EC2/VPS instance for the app server
  - [ ] `dns.tf`: Route53 or Cloud DNS pointing to the instance
- [ ] Use `terraform workspace` for dev vs prod
- [ ] Remote state backend: S3/GCS with state locking
- [ ] Output: instance IPs, DNS names

### 6.2 Ansible — Configuration Management

- [ ] Create an `ansible/` directory with inventory structure:
  ```
  ansible/
  ├── inventory/
  │   ├── dev.yml
  │   └── prod.yml
  ├── playbooks/
  │   ├── setup-server.yml
  │   ├── deploy-app.yml
  │   └── backup-db.yml
  ├── roles/
  │   ├── docker/
  │   ├── php/
  │   ├── mysql/
  │   └── monitoring/
  ```
- [ ] **`setup-server.yml`**: Install Docker, Docker Compose, configure firewall (UFW: allow 22, 80, 443), create deploy user, set timezone, configure unattended-upgrades
- [ ] **`deploy-app.yml`**: Pull latest images, run `docker compose up -d`, run DB migrations, health check
- [ ] **`backup-db.yml`**: `mysqldump` cinema DB → compressed backup → upload to S3/GCS bucket
- [ ] **`monitoring` role**: Install Prometheus node_exporter, configure Grafana/Loki if self-hosted

### 6.3 CI/CD Integration

- [ ] Terraform `plan` runs on PRs, `apply` runs on merge to `main`
- [ ] Ansible playbook runs as CD step after Terraform provisions or after new image push
- [ ] Use `ansible-vault` to encrypt secrets (DB passwords, API keys) in the repo
