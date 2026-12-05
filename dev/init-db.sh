#!/bin/bash
# Runs once, when the database is first made.
set -e
sql() { mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$@"; }
sql -e "CREATE DATABASE arguscms CHARACTER SET utf8mb4; CREATE DATABASE auth CHARACTER SET utf8mb4; CREATE DATABASE characters CHARACTER SET utf8mb4;
        CREATE USER 'argus'@'%' IDENTIFIED BY 'argus';
        GRANT ALL ON arguscms.* TO 'argus'@'%'; GRANT ALL ON auth.* TO 'argus'@'%'; GRANT SELECT ON characters.* TO 'argus'@'%';"
[ -f /sql/auth_database.sql ] && sql auth < /sql/auth_database.sql
[ -f /sql/characters_database.sql ] && sql characters < /sql/characters_database.sql
echo "ArgusCMS dev databases are ready."
