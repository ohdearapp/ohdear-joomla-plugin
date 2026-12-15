# JOOMLA picks the major version: 4, 5 or 6. Each runs on the oldest PHP that major supports well.
ARG JOOMLA=6

FROM joomla:4-php8.0-apache AS joomla4
FROM joomla:5-php8.2-apache AS joomla5
FROM joomla:6-php8.3-apache AS joomla6

FROM joomla${JOOMLA}

COPY ./certs/mkcert-rootCA.pem /usr/local/share/ca-certificates/mkcert-rootCA.crt

RUN update-ca-certificates
