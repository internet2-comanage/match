#!/bin/bash

# COmanage Match bash shell utilities
#
# Portions licensed to the University Corporation for Advanced Internet
# Development, Inc. ("UCAID") under one or more contributor license agreements.
# See the NOTICE file distributed with this work for additional information
# regarding copyright ownership.
#
# UCAID licenses this file to you under the Apache License, Version 2.0
# (the "License"); you may not use this file except in compliance with the
# License. You may obtain a copy of the License at:
#
# http://www.apache.org/licenses/LICENSE-2.0
#
# Unless required by applicable law or agreed to in writing, software
# distributed under the License is distributed on an "AS IS" BASIS,
# WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
# See the License for the specific language governing permissions and
# limitations under the License.

if [ -n "$COMANAGE_DEBUG" ]
then
    OUTPUT=/dev/stdout
else
    OUTPUT=/dev/null
fi

##########################################
# Consume injected environment variables
# Globals:
#   See function
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::consume_injected_environment() {
    
    echo "Examining environment variables..." > "$OUTPUT" 

    # Configuration details that may be injected through environment
    # variables or the contents of files.
    local injectable_config_vars

    injectable_config_vars=( 
        COMANAGE_MATCH_ADMIN_USERNAME
        COMANAGE_MATCH_DATABASE
        COMANAGE_MATCH_DATABASE_HOST
        COMANAGE_MATCH_DATABASE_PERSISTENT
        COMANAGE_MATCH_DATABASE_PORT
        COMANAGE_MATCH_DATABASE_USER
        COMANAGE_MATCH_DATABASE_USER_PASSWORD
        COMANAGE_MATCH_EMAIL_ACCOUNT
        COMANAGE_MATCH_EMAIL_ACCOUNT_PASSWORD
        COMANAGE_MATCH_EMAIL_FROM
        COMANAGE_MATCH_EMAIL_HOST
        COMANAGE_MATCH_EMAIL_PORT
        COMANAGE_MATCH_EMAIL_TIMEOUT
        COMANAGE_MATCH_EMAIL_TLS
        COMANAGE_MATCH_EMAIL_TRANSPORT
        COMANAGE_MATCH_HTTP_LISTEN_PORT
        COMANAGE_MATCH_HTTP_NO
        COMANAGE_MATCH_HTTPS_LISTEN_PORT
        COMANAGE_MATCH_HTTPS_NO
        COMANAGE_MATCH_OIDC_AUTH_REQUEST_PARAMS
        COMANAGE_MATCH_OIDC_CLIENT_ID
        COMANAGE_MATCH_OIDC_CLIENT_SECRET
        COMANAGE_MATCH_OIDC_CRYPTO_PASSPHRASE
        COMANAGE_MATCH_OIDC_FORWARD_HEADERS
        COMANAGE_MATCH_OIDC_PROVIDER_METADATA_URL
        COMANAGE_MATCH_OIDC_REMOTE_USER_CLAIM
        COMANAGE_MATCH_OIDC_SCOPES
        COMANAGE_MATCH_OIDC_SESSION_INACTIVITY_TIMEOUT
        COMANAGE_MATCH_OIDC_SESSION_MAX_DURATION
        COMANAGE_MATCH_NO_DATABASE_CONFIG
        COMANAGE_MATCH_NO_EMAIL_CONFIG
        COMANAGE_MATCH_REMOTE_IP
        COMANAGE_MATCH_REMOTE_IP_HEADER
        COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY
        COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY_LIST
        COMANAGE_MATCH_REMOTE_IP_PROXIES_HEADER
        COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL
        COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL_EXCEPTIONS
        COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY
        COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY_LIST
        COMANAGE_MATCH_SECURITY_SALT
        COMANAGE_MATCH_PHP_SESSION_REDIS_URL
        COMANAGE_MATCH_SKIP_SETUP
        COMANAGE_MATCH_SKIP_UPGRADE
        COMANAGE_MATCH_SLASH_ROOT_DIRECTORY
        COMANAGE_MATCH_VIRTUAL_HOST_FQDN
        COMANAGE_MATCH_VIRTUAL_HOST_REDIRECT_HTTP_NO
        COMANAGE_MATCH_VIRTUAL_HOST_SCHEME
        COMANAGE_MATCH_VIRTUAL_HOST_PORT
        HTTPS_CERT_FILE
        HTTPS_PRIVKEY_FILE
    )

    # If the file associated with a configuration variable is present then 
    # read the value from it into the appropriate variable. So for example
    # if the variable COMANAGE_MATCH_DATABASE_USER_PASSWORD_FILE exists and its
    # value points to a file on the file system then read the contents
    # of that file into the variable COMANAGE_MATCH_DATABASE_USER_PASSWORD.

    local config_var
    for config_var in "${injectable_config_vars[@]}"
    do
        local file_name
        eval file_name=\$"${config_var}_FILE";

        if [[ -e "$file_name" ]]; then
            declare -g "${config_var}"=`cat $file_name`
            echo "Set ${config_var} to be contents of ${file_name}" > "$OUTPUT"
        fi
    done

    echo "Done examining environment variables" > "$OUTPUT"
}

##########################################
# Enable the Apache HTTP Server virtual host
# Globals:
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::enable_virtual_host() {

    local a2site

    a2site="000-comanage"

    /usr/sbin/a2ensite "${a2site}" > "${OUTPUT}" 2>&1
}

##########################################
# Exec to start and become Apache HTTP Server
# Globals:
#   COMANAGE_MATCH_NO_DATABASE_CONFIG
#   COMANAGE_MATCH_NO_EMAIL_CONFIG
# Arguments:
#   Command and arguments to exec
# Returns:
#   Does not return
##########################################
function comanage_utils::exec_apache_http_server() {

    comanage_utils::consume_injected_environment

    comanage_utils::process_slash_root

    comanage_utils::prepare_local_directory

    if [[ -z ${COMANAGE_MATCH_NO_DATABASE_CONFIG} ]]; then
        comanage_utils::prepare_database_config
    fi

    if [[ -z ${COMANAGE_MATCH_NO_EMAIL_CONFIG} ]]; then
        comanage_utils::prepare_email_config
    fi

    comanage_utils::prepare_https_cert_key

    comanage_utils::prepare_server_name

    comanage_utils::prepare_mod_remoteip

    comanage_utils::prepare_virtual_host

    comanage_utils::enable_virtual_host

    comanage_utils::prepare_php_session

    comanage_utils::wait_database_connectivity

    comanage_utils::match_setup

    comanage_utils::match_upgrade

    comanage_utils::match_clear_cache

    comanage_utils::tmp_ownership

    # first arg is `-f` or `--some-option`
    if [ "${1#-}" != "$1" ]; then
        set -- apache2-foreground "$@"
    fi

    exec "$@"
}

##########################################
# Prepare database configuration
# Globals:
#   COMANAGE_MATCH_DATABASE
#   COMANAGE_MATCH_DATABASE_HOST
#   COMANAGE_MATCH_DATABASE_PERSISTENT
#   COMANAGE_MATCH_DATABASE_PORT
#   COMANAGE_MATCH_DATABASE_USER
#   COMANAGE_MATCH_DATABASE_USER_PASSWORD
#   COMANAGE_MATCH_DIR
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_database_config() {

    # If the COmanage Match database configuration file does not exist
    # then try to create it from injected information with reasonable defaults
    # that aid simple evaluation deployments.
    local database_config
    database_config="$COMANAGE_MATCH_DIR/local/Config/database.php"

    # File already exists so return.
    if [[ -e "$database_config" ]]; then
        return
    fi

    # File does not exist so create it.
    local php_string

    read -r -d '' php_string <<'EOF'
<?php

  return [
    'Datasources' => [
      'default' => [
      'className' => 'Cake\Database\Connection',
      'driver' => 'Cake\Database\Driver\Postgres',
EOF
    php_string+=$'\n      '
    php_string+="'persistent' => '${COMANAGE_MATCH_DATABASE_PERSISTENT:-false}',"

    php_string+=$'\n      '
    php_string+="'host' => '${COMANAGE_MATCH_DATABASE_HOST:-comanage-match-database}',"

    php_string+=$'\n      '
    php_string+="'username' => '${COMANAGE_MATCH_DATABASE_USER:-match_user}',"

    php_string+=$'\n      '
    php_string+="'password' => '${COMANAGE_MATCH_DATABASE_USER_PASSWORD:-password}'," 

    php_string+=$'\n      '
    php_string+="'database' => '${COMANAGE_MATCH_DATABASE:-match}',"

    # The value of port is an integer.
    if [[ -n "${COMANAGE_MATCH_DATABASE_PORT}" ]]; then
        php_string+=$'\n      '
        php_string+="'port' => ${COMANAGE_MATCH_DATABASE_PORT},"
    fi

    php_string+=$'\n      ]\n    ]\n\n  ];\n';

    printf "%s" "$php_string" > $database_config

    echo "Wrote new database configuration file ${database_config}" > "$OUTPUT"
}

##########################################
# Prepare email configuration
# Globals:
#   COMANAGE_MATCH_EMAIL_ACCOUNT
#   COMANAGE_MATCH_EMAIL_ACCOUNT_PASSWORD
#   COMANAGE_MATCH_EMAIL_FROM
#   COMANAGE_MATCH_EMAIL_HOST
#   COMANAGE_MATCH_EMAIL_PORT
#   COMANAGE_MATCH_EMAIL_TIMEOUT
#   COMANAGE_MATCH_EMAIL_TLS
#   COMANAGE_MATCH_EMAIL_TRANSPORT
#   COMANAGE_MATCH_DIR
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_email_config() {

    # If the COmanage Match email configuration file does not exist
    # then try to create it from injected information with reasonable defaults
    # that aid simple evaluation deployments.
    local email_config
    email_config="$COMANAGE_MATCH_DIR/local/Config/email.php"

    # File already exists so return.
    if [[ -e "$email_config" ]]; then
        return
    fi

    # File does not exist so create it.
    local php_string

    read -r -d '' php_string <<'EOF'
<?php
  return [
    'EmailTransport' => [
      'default' => [
EOF
    php_string+=$'\n        '
    php_string+="'transport' => '${COMANAGE_MATCH_EMAIL_TRANSPORT:-Smtp}',"

    if [[ -n "${COMANAGE_MATCH_EMAIL_HOST}" ]]; then
        php_string+=$'\n        '
        php_string+="'host' => '${COMANAGE_MATCH_EMAIL_HOST}',"
    fi

    # The value of port is an integer.
    if [[ -n "${COMANAGE_MATCH_EMAIL_PORT}" ]]; then
        php_string+=$'\n        '
        php_string+="'port' => ${COMANAGE_MATCH_EMAIL_PORT},"
    fi

    # The value of timeout is an integer.
    if [[ -n "${COMANAGE_MATCH_EMAIL_TIMEOUT}" ]]; then
        php_string+=$'\n        '
        php_string+="'timeout' => ${COMANAGE_MATCH_EMAIL_TIMEOUT},"
    fi

    if [[ -n "${COMANAGE_MATCH_EMAIL_ACCOUNT}" ]]; then
        php_string+=$'\n        '
        php_string+="'username' => '${COMANAGE_MATCH_EMAIL_ACCOUNT}',"
    fi

    if [[ -n "${COMANAGE_MATCH_EMAIL_ACCOUNT_PASSWORD}" ]]; then
        php_string+=$'\n        '
        php_string+="'password' => '${COMANAGE_MATCH_EMAIL_ACCOUNT_PASSWORD}',"
    fi

    # The value of tls is a PHP boolean.
    php_string+=$'\n        '
    php_string+="'tls' => ${COMANAGE_MATCH_EMAIL_TLS:-true},"

    php_string+=$'\n        ],'
    php_string+=$'\n    ],'
    php_string+=$'\n    '
    php_string+=$"'Email' => ["
    php_string+=$'\n      '
    php_string+=$"'default' => ["
    php_string+=$'\n        '
    php_string+=$"'transport' => 'default',"

    php_string+=$'\n        '

    # Prefer the array of sender email and name if available, but
    # if not then prefer the sender email over the older default
    # and if neither is set use a default since the 'from' 
    # configuration key is always required.
    if [[ -n "${COMANAGE_MATCH_EMAIL_FROM_EMAIL}" && -n "${COMANAGE_MATCH_EMAIL_FROM_NAME}" ]]; then
        php_string+="'from' => ['${COMANAGE_MATCH_EMAIL_FROM_EMAIL}' => '${COMANAGE_MATCH_EMAIL_FROM_NAME}'],"
    elif [[ -n "${COMANAGE_MATCH_EMAIL_FROM_EMAIL}" && -z "${COMANAGE_MATCH_EMAIL_FROM_NAME}" ]]; then
        php_string+="'from' => '${COMANAGE_MATCH_EMAIL_FROM_EMAIL}',"
    elif [[ -n "${COMANAGE_MATCH_EMAIL_FROM}" && -z "${COMANAGE_MATCH_EMAIL_FROM_EMAIL}" ]]; then
        php_string+="'from' => '${COMANAGE_MATCH_EMAIL_FROM}',"
    elif [[ -z "${COMANAGE_MATCH_EMAIL_FROM}" ]]; then
        php_string+="'from' => 'you@localhost',"
    fi

    php_string+=$'\n      ],\n    ],\n  ];\n'

    printf "%s" "$php_string" > $email_config
}

##########################################
# Prepare cert and key for HTTPS
# Globals:
#   HTTPS_CERT_FILE
#   HTTPS_PRIVKEY_FILE
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_https_cert_key() {

    local cert_path
    local privkey_path
    local web_user

    if [[ -e '/etc/debian_version' ]]; then
        cert_path='/etc/apache2/cert.pem'
        privkey_path='/etc/apache2/privkey.pem'
        web_user='www-data'
    elif [[ -e '/etc/centos-release' ]]; then
        cert_path='/etc/httpd/cert.pem'
        privkey_path='/etc/httpd/privkey.pem'
        web_user='apache'
    fi

    # If defined use configured location of Apache HTTP Server 
    # HTTPS certificate and key files. The certificate file may also
    # include intermediate CA certificates, sorted from leaf to root.
    if [[ -n "${HTTPS_CERT_FILE}" ]]; then
        rm -f "${cert_path}"
        cp "${HTTPS_CERT_FILE}" "${cert_path}"
        chown "${web_user}" "${cert_path}"
        chmod 0644 "${cert_path}"
        echo "Copied HTTPS certificate file ${HTTPS_CERT_FILE} to ${cert_path}" > "$OUTPUT"
        echo "Set ownership of ${cert_path} to ${web_user}" > "$OUTPUT"
    fi

    if [[ -n "${HTTPS_PRIVKEY_FILE}" ]]; then
        rm -f "${privkey_path}"
        cp "${HTTPS_PRIVKEY_FILE}" "${privkey_path}"
        chown "${web_user}" "${privkey_path}"
        chmod 0600 "${privkey_path}"
        echo "Copied HTTPS private key file ${HTTPS_PRIVKEY_FILE} to ${privkey_path}" > "$OUTPUT"
        echo "Set ownership of ${privkey_path} to ${web_user}" > "$OUTPUT"
    fi
}

##########################################
# Prepare local directory structure
# Globals:
#   COMANAGE_MATCH_DIR
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_local_directory() {

    # Make sure the directory structure we need is available
    # in the data volume for $COMANAGE_MATCH_DIR/local
    local directories

    declare -a directories=("Config"
                            "logs"
                            "tmp"
                            )

    local dir
    local full_path
    for dir in "${directories[@]}"
    do
        full_path="${COMANAGE_MATCH_DIR}/local/${dir}"
        if [[ ! -d "${full_path}" ]]; then
            mkdir -p "${full_path}" > "$OUTPUT" 2>&1
            echo "Created directory ${full_path}"
        fi
    done
}

##########################################
# Prepare mod_remoteip
# Globals:
#   COMANAGE_MATCH_REMOTE_IP
#   COMANAGE_MATCH_REMOTE_IP_HEADER
#   COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY
#   COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY_LIST
#   COMANAGE_MATCH_REMOTE_IP_PROXIES_HEADER
#   COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL
#   COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL_EXCEPTIONS
#   COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY
#   COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY_LIST
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_mod_remoteip() {

    local remoteip_config
    remoteip_config="/etc/apache2/mods-available/remoteip.conf"

    if [[ -n "${COMANAGE_MATCH_REMOTE_IP}" ]]; then
        echo "RemoteIPHeader ${COMANAGE_MATCH_REMOTE_IP_HEADER:-X-Forwarded-For}" >> $remoteip_config

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY}" ]]; then
            echo "RemoteIPInternalProxy ${COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY_LIST}" ]]; then
            echo "RemoteIPInternalProxyList ${COMANAGE_MATCH_REMOTE_IP_INTERNAL_PROXY_LIST}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_PROXIES_HEADER}" ]]; then
            echo "RemoteIPProxiesHeader ${COMANAGE_MATCH_REMOTE_IP_PROXIES_HEADER}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL}" ]]; then
            echo "RemoteIPProxyProtocol ${COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL_EXCEPTIONS}" ]]; then
            echo "RemoteIPProxyProcotolException ${COMANAGE_MATCH_REMOTE_IP_PROXY_PROTOCOL_EXCEPTIONS}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY}" ]]; then
            echo "RemoteIPTrustedProxy ${COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY}" >> $remoteip_config
        fi

        if [[ -n "${COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY_LIST}" ]]; then
            echo "RemoteIPTrustedProxyList ${COMANAGE_MATCH_REMOTE_IP_TRUSTED_PROXY_LIST}" >> $remoteip_config
        fi

        /usr/sbin/a2enmod remoteip > "$OUTPUT" 2>&1
    fi
}

##########################################
# Prepare PHP session storage
# Globals:
#   COMANAGE_MATCH_PHP_SESSION_REDIS_URL
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_php_session() {

    local php_ini
    php_ini="/usr/local/etc/php"

    # Configure Redis for sessions if so configured.
    if [[ -n "${COMANAGE_MATCH_PHP_SESSION_REDIS_URL}" ]]; then
        sed -i -e '/session.save_handler/ s+files+redis+' $php_ini > ${OUTPUT} 2>&1
        sed -i -e "/session.save_handler/a session.save_path = ${COMANAGE_MATCH_PHP_SESSION_REDIS_URL}" $phi_ini > ${OUTPUT} 2>&1
    fi
}

##########################################
# Prepare web server name
# Globals:
#   SERVER_NAME
#   COMANAGE_MATCH_VIRTUAL_HOST_FQDN
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_server_name() {
    
    # If COMANAGE_MATCH_VIRTUAL_HOST_FQDN has not been injected try to determine
    # it from the HTTPS_CERT_FILE.
    if [[ -z "$COMANAGE_MATCH_VIRTUAL_HOST_FQDN" ]]; then
        COMANAGE_MATCH_VIRTUAL_HOST_FQDN=$(openssl x509 -in /etc/apache2/cert.pem -text -noout | 
                      sed -n '/X509v3 Subject Alternative Name:/ {n;p}' | 
                      sed -E 's/.*DNS:(.*)\s*$/\1/')
        if [[ -n "$COMANAGE_MATCH_VIRTUAL_HOST_FQDN" ]]; then
            echo "Set COMANAGE_MATCH_VIRTUAL_HOST_FQDN=${COMANAGE_MATCH_VIRTUAL_HOST_FQDN} using Subject Alternative Name from x509 certificate" > "$OUTPUT"
        else
            COMANAGE_MATCH_VIRTUAL_HOST_FQDN=$(openssl x509 -in /etc/apache2/cert.pem -subject -noout | 
                          sed -E 's/subject=.*CN=(.*)\s*/\1/')
            if [[ -n "$COMANAGE_MATCH_VIRTUAL_HOST_FQDN" ]]; then
                echo "Set COMANAGE_MATCH_VIRTUAL_HOST_FQDN=${COMANAGE_MATCH_VIRTUAL_HOST_FQDN} using CN from x509 certificate" > "$OUTPUT"
            fi
        fi
    fi

    # Configure Apache HTTP Server with the server name.
    # This configures the server name for the default Debian
    # Apache HTTP Server configuration but not the server name used
    # by any virtual hosts.
    if [[ -e '/etc/debian_version' ]]; then
        cat > /etc/apache2/conf-available/server-name.conf <<EOF
ServerName ${COMANAGE_MATCH_VIRTUAL_HOST_FQDN:-unknown}
EOF
        a2enconf server-name.conf > "$OUTPUT" 2>&1
    fi

    # Export the server name so that it may be used by 
    # Apache HTTP Server virtual host configurations.
    export COMANAGE_MATCH_VIRTUAL_HOST_FQDN
}

##########################################
# Prepare web server virtual host configuration
# Globals:
#   COMANAGE_MATCH_HTTP_LISTEN_PORT
#   COMANAGE_MATCH_HTTP_NO
#   COMANAGE_MATCH_HTTPS_LISTEN_PORT
#   COMANAGE_MATCH_HTTPS_NO
#   COMANAGE_MATCH_VIRTUAL_HOST_REDIRECT_HTTP_NO
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::prepare_virtual_host() {

    local ports_config
    local virtual_host_config

    ports_config="/etc/apache2/ports.conf"
    virtual_host_config="/etc/apache2/sites-available/000-comanage.conf"

    # Configure the listening ports.
    /bin/rm -f $ports_config > "${OUTPUT}" 2>&1

    if [[ -z "${COMANAGE_MATCH_HTTP_NO}" ]]; then
        echo "Listen ${COMANAGE_MATCH_HTTP_LISTEN_PORT:-80}" >> $ports_config
    fi

    if [[ -z "${COMANAGE_MATCH_HTTPS_NO}" ]]; then
        echo "Listen ${COMANAGE_MATCH_HTTPS_LISTEN_PORT:-443}" >> $ports_config
    fi

    # Do not overwrite an existing virtual host configuration.
    if [[ -e $virtual_host_config ]]; then
        return 0
    fi

    if [[ -z "${COMANAGE_MATCH_HTTP_NO}" ]]; then
        # Write configuration for HTTP virtual host.
        comanage_utils::virtual_host_http_opening $virtual_host_config

        if [[ -z "${COMANAGE_MATCH_VIRTUAL_HOST_REDIRECT_HTTP_NO}" ]]; then
            # Write configuration for redirecting HTTP to HTTPS.
            comanage_utils::virtual_host_http_redirect $virtual_host_config
        else
            # Write full configuration for HTTP including authentication.
            comanage_utils::virtual_host_general_config $virtual_host_config
            comanage_utils::virtual_host_authentication $virtual_host_config
        fi

        # Write close for virtual host.
        comanage_utils::virtual_host_close $virtual_host_config

    fi

    if [[ -z "${COMANAGE_MATCH_HTTPS_NO}" ]]; then
        # Write configuration for HTTPS.
        comanage_utils::virtual_host_https_opening $virtual_host_config
        comanage_utils::virtual_host_general_config $virtual_host_config
        comanage_utils::virtual_host_authentication $virtual_host_config
        comanage_utils::virtual_host_close $virtual_host_config
    fi
}

##########################################
# Process slash root directory if exists
# Globals:
#   COMANAGE_MATCH_SLASH_ROOT_DIRECTORY
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::process_slash_root() {

    local slash_root

    slash_root="${COMANAGE_MATCH_SLASH_ROOT_DIRECTORY:-/opt/match/slashRoot}"

    # Exit if directory does not exist.
    if [[ ! -d "${slash_root}" ]]; then
        return 0
    fi

    echo "Processing slash root directory ${slash_root}..."

    pushd "${slash_root}"

    # Copy all files and symlinks and preserve all details but exclude any files
    # for the Shibboleth SP if they exist to allow the Shib SP
    # entrypoint script to process that path and prevent a race
    # condition.
    find . -type f,l -not -path "./etc/shibboleth/*" | xargs -I{} cp --preserve=all --parents --no-dereference {} / > ${OUTPUT} 2>&1

    popd

    echo "Done processing slash root directory ${slash_root}"
}

##########################################
# Clear CakePHP cache files
# Globals:
#   COMANAGE_MATCH_DIR
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::match_clear_cache() {

    pushd "${COMANAGE_MATCH_DIR}/app" > "$OUTPUT" 2>&1

    ./bin/cake cache clear_all > "$OUTPUT" 2>&1
    ./bin/cake schema_cache clear > "$OUTPUT" 2>&1

    echo "Cleared COmanage Match CakePHP cache files" > "$OUTPUT"

    popd > "$OUTPUT" 2>&1
}

##########################################
# Run COmanage Match setup shell command
# Globals:
#   COMANAGE_MATCH_ADMIN_USERNAME
#   COMANAGE_MATCH_DIR
#   COMANAGE_MATCH_SECURITY_SALT
#   COMANAGE_MATCH_SKIP_SETUP
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::match_setup() {

    if [[ -n "${COMANAGE_MATCH_SKIP_SETUP}" ]]; then
        echo "Skipping database setup step" > "$OUTPUT" 2>&1
        return 0
    fi

    # We only want to run the setup script once since it creates
    # state in the database. 
    local auto_generated_security
    pushd "$COMANAGE_MATCH_DIR/app" > "$OUTPUT" 2>&1
    echo "Testing if COmanage Match setup has been done previously..." > "$OUTPUT"
    if ! ./bin/cake databaseSetupAlready > "$OUTPUT" 2>&1; then
        echo "COmanage Match database is not setup yet..." > "$OUTPUT"
        rm -f "$COMANAGE_MATCH_DIR/local/Config/security.salt" > "$OUTPUT" 2>&1
        echo "Running ./bin/cake setup..." > "$OUTPUT"
        ./bin/cake setup --admin-username "${COMANAGE_MATCH_ADMIN_USERNAME}" > "$OUTPUT" 2>&1
        echo "Set admin username ${COMANAGE_MATCH_ADMIN_USERNAME}" > "$OUTPUT"
        auto_generated_security=1
    fi

    popd > "$OUTPUT" 2>&1

    comanage_utils::match_clear_cache

    # If COmanage Match CakePHP security salt has been
    # injected and the files do not otherwise exist create them.
    if [[ -n "$COMANAGE_MATCH_SECURITY_SALT" &&
          ( -n "$auto_generated_security" || ! -e "$COMANAGE_MATCH_DIR/local/Config/security.salt" ) ]]; then
        echo "$COMANAGE_MATCH_SECURITY_SALT" > "$COMANAGE_MATCH_DIR/local/Config/security.salt"
    fi
}

##########################################
# Run COmanage Match upgradeVersion shell command
# Globals:
#   COMANAGE_MATCH_DATABASE_SCHEMA_FORCE
#   COMANAGE_MATCH_DATABASE_SKIP_UPGRADE
#   COMANAGE_MATCH_DIR
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::match_upgrade() {

    if [[ -n "${COMANAGE_MATCH_SKIP_UPGRADE}" ]]; then
        echo "Skipping upgrade step" > "$OUTPUT" 2>&1
        return 0
    fi

    # We always run upgradeVersion since it will not make any changes
    # if the current and target versions are the same or if
    # an upgrade from the current to the target version is not allowed.

    # First clear the caches.
    comanage_utils::match_clear_cache

    pushd "$COMANAGE_MATCH_DIR/app" > "$OUTPUT" 2>&1
    echo "Running ./bin/cake upgradeVersion..." > "$OUTPUT"
    ./bin/cake upgradeVersion > "$OUTPUT" 2>&1
    echo "Done running ./bin/cake upgradeVersion" > "$OUTPUT"
    echo "You may ignore errors reported above if the Current and Target versions are the same" > "$OUTPUT"
    popd > "$OUTPUT" 2>&1

    # Force a datbase update if requested. This is helpful when deploying
    # a new version of the code that does not result in a change in the
    # version number and so upgradeVersion does not fire. An example
    # of this scenario is when new code is introduced in the develop
    # branch but before a release happens.
    if [ -n "$COMANAGE_MATCH_DATABASE_SCHEMA_FORCE" ]; then
        echo "Forcing a database schema update..." > "$OUTPUT"
        pushd "$COMANAGE_MATCH_DIR/app" > "$OUTPUT" 2>&1
        ./bin/cake database > "$OUTPUT" 2>&1
        echo "Done forcing database schema update" > "$OUTPUT"
        popd > "$OUTPUT" 2>&1
    fi

    # Clear the caches again.
    comanage_utils::match_clear_cache
}

##########################################
# Set tmp directory file ownership
# Globals:
#   COMANAGE_MATCH_DIR
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::tmp_ownership() {

    # Ensure that the web server user owns the tmp directory
    # and all children.
    local tmp_dir
    local ownership

    if [[ -e '/etc/debian_version' ]]; then
        ownership='www-data:www-data'
    elif [[ -e '/etc/centos-release' ]]; then
        ownership='apache:apache'
    fi

    tmp_dir="${COMANAGE_MATCH_DIR}/app/tmp"

    chown -R "${ownership}" "${tmp_dir}"

    echo "Recursively set ownership of ${tmp_dir} to ${ownership}" > "$OUTPUT"

}

##########################################
# Write virtual host authentication stanza
# Globals:
#  COMANAGE_MATCH_OIDC_AUTH_REQUEST_PARAMS
#  COMANAGE_MATCH_OIDC_CLIENT_ID
#  COMANAGE_MATCH_OIDC_CLIENT_SECRET
#  COMANAGE_MATCH_OIDC_CRYPTO_PASSPHRASE
#  COMANAGE_MATCH_OIDC_FORWARD_HEADERS
#  COMANAGE_MATCH_OIDC_PROVIDER_METADATA_URL
#  COMANAGE_MATCH_OIDC_REMOTE_USER_CLAIM
#  COMANAGE_MATCH_OIDC_SCOPES
#  COMANAGE_MATCH_OIDC_SESSION_INACTIVITY_TIMEOUT
#  COMANAGE_MATCH_OIDC_SESSION_MAX_DURATION
#  COMANAGE_MATCH_VIRTUAL_HOST_FQDN
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_authentication() {
        local a2query_out
        local mod_auth_openidc
        local shib
        local virtual_host_config

        virtual_host_config="$1"

        mod_auth_openidc=0
        shib=0

        # Test for mod_auth_openidc module.
        (a2query -m auth_openidc) > /dev/null 2>&1
        a2query_out=$?
        if [[ $a2query_out -eq 0 ]]; then
            mod_auth_openidc=1
        fi

        # Test for shib2 module.
        (a2query -m shib2) > /dev/null 2>&1
        a2query_out=$?
        if [[ $a2query_out -eq 0 ]]; then
            shib=1
        fi

        # Write mod_auth_openidc if module enabled.
        if [[ $mod_auth_openidc -eq 1 ]]; then
            cat >> $virtual_host_config <<EOF

OIDCProviderMetadataURL ${COMANAGE_MATCH_OIDC_PROVIDER_METADATA_URL}
OIDCRemoteUserClaim ${COMANAGE_MATCH_OIDC_REMOTE_USER_CLAIM:-sub}

OIDCClientID ${COMANAGE_MATCH_OIDC_CLIENT_ID}
OIDCClientSecret ${COMANAGE_MATCH_OIDC_CLIENT_SECRET}

OIDCScope "${COMANAGE_MATCH_OIDC_SCOPES:-openid}"
OIDCCryptoPassphrase ${COMANAGE_MATCH_OIDC_CRYPTO_PASSPHRASE}

OIDCRedirectURI https://${COMANAGE_MATCH_VIRTUAL_HOST_FQDN}/secure/redirect

OIDCSessionInactivityTimeout ${COMANAGE_MATCH_OIDC_SESSION_INACTIVITY_TIMEOUT:-3600}
OIDCSessionMaxDuration ${COMANAGE_MATCH_OIDC_SESSION_MAX_DURATION:-3600}
EOF

            if [[ -n "${COMANAGE_MATCH_OIDC_FORWARD_HEADERS}" ]]; then
                cat >> $virtual_host_config <<EOF
OIDCXForwardedHeaders X-Forwarded-Host X-Forwarded-Port X-Forwarded-Proto
EOF
            fi

            if [[ -n "${COMANAGE_MATCH_OIDC_AUTH_REQUEST_PARAMS}" ]]; then
                cat >> $virtual_host_config <<EOF
OIDCAuthRequestParams ${COMANAGE_MATCH_OIDC_AUTH_REQUEST_PARAMS}
EOF
            fi

            cat >> $virtual_host_config <<EOF

<Location /secure/redirect>
  AuthType openid-connect
  Require valid-user
</Location>

<Directory /var/www/html/match>
Options Indexes FollowSymLinks
DirectoryIndex index.php
AllowOverride All
AuthType openid-connect
OIDCUnAuthAction pass
Require valid-user
</Directory>

<Directory /var/www/html/match/auth/login>
AuthType openid-connect
OIDCUnAuthAction auth
Require valid-user
</Directory>

RewriteEngine On
RewriteCond %{QUERY_STRING} !after_redirect
RewriteRule ^/match/auth/logout/logout.php https://%{HTTP_HOST}/secure/redirect?logout=https://%{HTTP_HOST}/match/auth/logout/logout.php?after_redirect [L,R]
EOF

        # Write shib if module enabled.
        elif [[ $shib -eq 1 ]]; then
            cat >> $virtual_host_config <<EOF

<Location "/Shibboleth.sso">
SetHandler shib
</Location>

<Directory /var/www/html/match/auth/login>
AuthType shibboleth
ShibRequestSetting requireSession 1
Require valid-user
</Directory>

<Location />
AuthType shibboleth
Require shibboleth
</Location>

RewriteEngine On
RewriteCond %{QUERY_STRING} !after_redirect
RewriteRule ^/match/auth/logout/logout.php https://%{HTTP_HOST}/Shibboleth.sso/Logout?return=https://%{HTTP_HOST}/match/auth/logout/logout.php?after_redirect [L,R]
EOF

        # Else assume basic authentication.
        else
            cat >> $virtual_host_config <<EOF

<Directory /var/www/html/match/auth/login>
AuthType Basic
AuthName "COmanage Match Login"
AuthBasicProvider file
AuthUserFile "/etc/apache2/basic-auth"
Require valid-user
</Directory>
EOF
        fi
}

##########################################
# Write virtual host closing stanza
# Globals:
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_close() {
        local virtual_host_config

        virtual_host_config="$1"

        cat >> $virtual_host_config <<EOF

</VirtualHost>
EOF
}

##########################################
# Write virtual host general configuration
# Globals:
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_general_config() {

        local virtual_host_config
        virtual_host_config="$1"

        cat >> $virtual_host_config <<"EOF"
DocumentRoot /var/www/html

RedirectMatch ^/$ /match/

LogFormat "%a %h %l %u %t \"%r\" %>s %O \"%{Referer}i\" \"%{User-Agent}i\"" combined
LogLevel warn
ErrorLog ${APACHE_LOG_DIR}/error.log
CustomLog ${APACHE_LOG_DIR}/access.log combined

<Directory /var/www/html/match>
Options Indexes FollowSymLinks
DirectoryIndex index.php
AllowOverride All
Require all granted
</Directory>
EOF

}

##########################################
# Write virtual host HTTP opening stanza
# Globals:
#  COMANAGE_MATCH_HTTP_LISTEN_PORT
#  COMANAGE_MATCH_VIRTUAL_HOST_FQDN
#  COMANAGE_MATCH_VIRTUAL_HOST_PORT
#  COMANAGE_MATCH_VIRTUAL_HOST_SCHEME
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_http_opening() {

        local virtual_host_config
        virtual_host_config="$1"

        cat >> $virtual_host_config <<EOF
<VirtualHost *:${COMANAGE_MATCH_HTTP_LISTEN_PORT:-80}>
ServerName ${COMANAGE_MATCH_VIRTUAL_HOST_SCHEME:-http}://${COMANAGE_MATCH_VIRTUAL_HOST_FQDN}:${COMANAGE_MATCH_VIRTUAL_HOST_PORT:-80}
UseCanonicalName On

Header set Content-Security-Policy "frame-ancestors 'self';"

EOF
}

##########################################
# Write virtual host HTTPS opening stanza
# Globals:
#  COMANAGE_MATCH_VIRTUAL_HOST_SCHEME
#  COMANAGE_MATCH_VIRTUAL_HOST_FQDN
#  COMANAGE_MATCH_VIRTUAL_HOST_PORT
#  COMANAGE_MATCH_HTTPS_LISTEN_PORT
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_https_opening() {

        local virtual_host_config
        virtual_host_config="$1"

        cat >> $virtual_host_config <<EOF
<VirtualHost *:${COMANAGE_MATCH_HTTPS_LISTEN_PORT:-443}>
ServerName ${COMANAGE_MATCH_VIRTUAL_HOST_SCHEME:-https}://${COMANAGE_MATCH_VIRTUAL_HOST_FQDN}:${COMANAGE_MATCH_VIRTUAL_HOST_PORT:-443}
UseCanonicalName On

Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains"
Header set Content-Security-Policy "frame-ancestors 'self';"

SSLEngine on
SSLProtocol all -SSLv2 -SSLv3
SSLCipherSuite EECDH+AESGCM:EDH+AESGCM:AES256+EECDH:AES256+EDH
SSLHonorCipherOrder on

SSLCertificateFile /etc/apache2/cert.pem
SSLCertificateKeyFile /etc/apache2/privkey.pem
EOF

}

##########################################
# Write virtual host HTTP redirect stanza
# Globals:
# Arguments:
#   Path to file
# Returns:
#   None
##########################################
function comanage_utils::virtual_host_http_redirect() {

        local virtual_host_config
        virtual_host_config="$1"

        cat >> $virtual_host_config <<"EOF"
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}:443%{REQUEST_URI} [R=302,L,QSA]
EOF

}

##########################################
# Wait until able to connect to database
# Globals:
#   COMANAGE_MATCH_DIR
#   OUTPUT
# Arguments:
#   None
# Returns:
#   None
##########################################
function comanage_utils::wait_database_connectivity() {
    pushd "$COMANAGE_MATCH_DIR/app" > "$OUTPUT" 2>&1

    # Loop until we are able to open a connection to the database.
    echo "Testing database connectivity..." > "$OUTPUT"
    until ./bin/cake databaseConnectivityTest > "$OUTPUT" 2>&1; do
        >&2 echo "Database is unavailable - sleeping"
        sleep 1
    done

    echo "Database is available" > "$OUTPUT"

    popd > "$OUTPUT" 2>&1
}
