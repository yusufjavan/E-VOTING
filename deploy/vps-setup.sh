#!/usr/bin/env bash
#
# Bootstrap VPS (Ubuntu) untuk CSSMoRA E-Voting — dijalankan SEKALI sebagai root.
#   ssh root@<IP> 'bash -s' < deploy/vps-setup.sh
# atau salin & jalankan langsung di VPS.
#
set -euo pipefail

REPO_URL="https://github.com/yusufjavan/E-VOTING.git"
DEPLOY_PATH="/opt/evoting"

echo "==> 1. Install Docker Engine + compose plugin (jika belum)"
if ! command -v docker >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sh
fi
docker --version
docker compose version

echo "==> 2. Clone repo ke ${DEPLOY_PATH} (branch production)"
if [ ! -d "${DEPLOY_PATH}/.git" ]; then
  git clone --branch production "${REPO_URL}" "${DEPLOY_PATH}"
else
  git -C "${DEPLOY_PATH}" fetch --all --prune
  git -C "${DEPLOY_PATH}" checkout production
  git -C "${DEPLOY_PATH}" reset --hard origin/production
fi

echo "==> 3. Pasang kunci publik deploy GitHub Actions ke authorized_keys"
echo "    (Tempelkan isi deploy/github-actions-deploy.pub yang diberikan,"
echo "     atau tambahkan manual ke ~/.ssh/authorized_keys)"
mkdir -p ~/.ssh && chmod 700 ~/.ssh
touch ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys

echo "==> 4. Buka firewall port 80/443 bila ufw aktif"
if command -v ufw >/dev/null 2>&1; then
  ufw allow 80/tcp  || true
  ufw allow 443/tcp || true
fi

echo "==> Selesai. Setelah kunci publik terpasang & GitHub Secrets diisi,"
echo "    jalankan workflow 'Deploy to VPS' (push ke production atau Run workflow)."
