#!/bin/sh
# Starts Dolibarr (image tag $1, default latest) + MariaDB in docker, runs tests/e2e.py, removes the containers.
set -e
cd "$(dirname "$0")/.."
TAG=${1:-latest}; P=18089; N=st-e2e-$$
docker network create $N >/dev/null
docker run -d --name $N-db --network $N -e MARIADB_ROOT_PASSWORD=r -e MARIADB_DATABASE=dolibarr -e MARIADB_USER=doli -e MARIADB_PASSWORD=dolipw mariadb:10.11 >/dev/null
sleep 15
docker run -d --name $N-web --network $N -p 127.0.0.1:$P:80 -e DOLI_DB_HOST=$N-db -e DOLI_DB_NAME=dolibarr -e DOLI_DB_USER=doli -e DOLI_DB_PASSWORD=dolipw \
  -e DOLI_ADMIN_LOGIN=admin -e DOLI_ADMIN_PASSWORD=Adm1nPass -e DOLI_INSTALL_AUTO=1 -e DOLI_INIT_DEMO=0 -e DOLI_URL_ROOT=http://127.0.0.1:$P dolibarr/dolibarr:$TAG >/dev/null
sleep 70
docker exec $N-web sh -c 'chmod u+w /var/www/html/custom; chown www-data /var/www/html/custom'
python3 tests/e2e.py http://127.0.0.1:$P admin Adm1nPass dist/module_saunatools-*.zip ${2:-} || RC=$?
docker rm -f $N-web $N-db >/dev/null; docker network rm $N >/dev/null
exit ${RC:-0}
