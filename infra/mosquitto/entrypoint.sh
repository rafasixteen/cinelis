#!/bin/sh

set -eu

: "${MQTT_PORT:?MQTT_PORT is required}"
: "${MQTT_WEBSOCKET_PORT:?MQTT_WEBSOCKET_PORT is required}"
: "${MQTT_USERNAME:?MQTT_USERNAME is required}"
: "${MQTT_PASSWORD:?MQTT_PASSWORD is required}"

password_file=/mosquitto/data/passwd
config_file=/tmp/cinelis-mosquitto.conf

sed \
	-e "s/__MQTT_PORT__/${MQTT_PORT}/g" \
	-e "s/__MQTT_WEBSOCKET_PORT__/${MQTT_WEBSOCKET_PORT}/g" \
	/mosquitto/config/mosquitto.conf > "$config_file"

if [ ! -s "$password_file" ]; then
	mosquitto_passwd -b -c "$password_file" "$MQTT_USERNAME" "$MQTT_PASSWORD"
fi

chmod 600 "$password_file"
chown mosquitto:mosquitto "$password_file"

exec mosquitto -c "$config_file"
