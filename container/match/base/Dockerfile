# COmanage Match Dockerfile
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
ARG PHP_IMAGE_VERSION=8.1.21
FROM php:${PHP_IMAGE_VERSION}-apache-bullseye

# Official PHP image with Apache HTTPD includes
# --with-openssl
# but intl, pdo, pdo_pgsql, pgsql
# extensions must be built.
RUN apt-get update && apt-get install -y \
         libicu-dev \
         libpq-dev \
         patch \
         ssl-cert \
         wget \
         zlib1g \
         libpcre3-dev \
      && docker-php-ext-configure intl \
      && docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
      && docker-php-ext-install intl pdo pdo_pgsql pgsql \
      && docker-php-source delete \
      && apt-get purge -y \
         libicu-dev \
         libpq-dev \
      && apt-get clean

# Build the redis extension to use Redis for session storage.
RUN docker-php-source extract \
    && pecl bundle -d /usr/src/php/ext redis \
    && docker-php-ext-install redis \
    && docker-php-ext-enable redis \
    && docker-php-source delete

# Copy the production php.ini into place.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ARG COMANAGE_MATCH_VERSION
ENV COMANAGE_MATCH_VERSION ${COMANAGE_MATCH_VERSION:-develop}
LABEL comanage_match_version=${COMANAGE_MATCH_VERSION}

ARG COMANAGE_MATCH_DIR
ENV COMANAGE_MATCH_DIR ${COMANAGE_MATCH_DIR:-/srv/comanage-match}
LABEL comanage_match_dir=${COMANAGE_MATCH_DIR}

WORKDIR $COMANAGE_MATCH_DIR

COPY app ${COMANAGE_MATCH_DIR}/app/
COPY LICENSE ${COMANAGE_MATCH_DIR}/
COPY NOTICE ${COMANAGE_MATCH_DIR}/

RUN rm -f ${COMANAGE_MATCH_DIR}/app/tmp \
    && rm -r ${COMANAGE_MATCH_DIR}/app/logs \
    && mkdir ${COMANAGE_MATCH_DIR}/app/tmp \
    && chown -R www-data:www-data ${COMANAGE_MATCH_DIR}/app/tmp \
    && cd /var/www/html \
    && ln -s ${COMANAGE_MATCH_DIR}/app/webroot match \
    && chown -h www-data:www-data match \
    && mkdir ${COMANAGE_MATCH_DIR}/local

RUN a2enmod headers \
      && a2enmod ssl \
      && a2enmod rewrite \
      && a2dissite 000-default.conf \
      && a2disconf other-vhosts-access-log \
      && cd /etc/apache2 \
      && ln -s /etc/ssl/certs/ssl-cert-snakeoil.pem cert.pem \
      && ln -s /etc/ssl/private/ssl-cert-snakeoil.key privkey.pem

COPY container/match/base/comanage_utils.sh /usr/local/lib/
COPY container/match/base/comanage_shibboleth_sp_utils.sh /usr/local/lib/
COPY container/match/base/docker-comanage-match-entrypoint /usr/local/bin/

COPY container/match/base/DatabaseConnectivityTestCommand.php ${COMANAGE_MATCH_DIR}/app/src/Command/
COPY container/match/base/DatabaseSetupAlreadyCommand.php ${COMANAGE_MATCH_DIR}/app/src/Command/

EXPOSE 80 443

# Allow values for first administrator bootstrapped into the
# platform to be specified at image build time, in addition to
# being injected at run time through the entrypoint script.
ARG COMANAGE_MATCH_ADMIN_USERNAME

# Set simple defaults for first administrator bootstrapped into the
# platform to make simple evaluation of the platform easier.
ENV COMANAGE_MATCH_ADMIN_USERNAME ${COMANAGE_MATCH_ADMIN_USERNAME:-match.admin}

# Signal this is a containerized deployment
ENV COMANAGE_MATCH_CONTAINER=1

ENTRYPOINT ["docker-comanage-match-entrypoint"]

CMD ["apache2-foreground"]
