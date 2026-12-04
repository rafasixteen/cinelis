#!/bin/sh

set -eu

password_file=/mosquitto/data/passwd

if [ ! -s "$password_file" ]; then
	mosquitto_passwd -b -c "$password_file" "$MQTT_USERNAME" "$MQTT_PASSWORD"
fi

chmod 600 "$password_file"
chown mosquitto:mosquitto "$password_file"

exec mosquitto -c /mosquitto/config/mosquitto.conf
