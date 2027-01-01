package compose_test

import rego.v1

import data.compose

good := {
	"image": "app:1.0",
	"restart": "unless-stopped",
	"healthcheck": {"test": "true"},
	"mem_limit": "128m",
	"environment": {"DB_PASSWORD": "${DB_PASSWORD:-}", "DB_PASSWORD_FILE": "/run/x"},
}

test_service_yang_benar_dan_sekali_jalan_lolos if {
	result := compose.deny with input as {"services": {"app": good, "init": {"image": "alpine:3.20", "restart": "no"}}}
	count(result) == 0
}

test_tanpa_restart_healthcheck_dan_limit_ditolak if {
	result := compose.deny with input as {"services": {"app": {"image": "app:1.0"}}}
	count(result) == 3
}

test_konfigurasi_berbahaya_ditolak if {
	bad := object.union(good, {
		"image": "app:latest",
		"privileged": true,
		"volumes": ["/var/run/docker.sock:/var/run/docker.sock"],
		"environment": {"DB_PASSWORD": "contoh"},
	})
	result := compose.deny with input as {"services": {"app": bad}}
	count(result) == 4
}
