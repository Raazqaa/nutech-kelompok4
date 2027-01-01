package dockerfile_test

import rego.v1

import data.dockerfile

from(image, stage) := {"Cmd": "from", "Value": [image], "Stage": stage}

health(stage) := {"Cmd": "healthcheck", "Value": ["CMD", "true"], "Stage": stage}

test_dockerfile_yang_benar_lolos if {
	result := dockerfile.deny with input as [
		{"Cmd": "from", "Value": ["composer:2.8", "AS", "builder"], "Stage": 0},
		from("builder", 1),
		{"Cmd": "env", "Value": ["APP_ENV", "production", "="], "Stage": 1},
		health(1),
	]
	count(result) == 0
}

test_latest_dan_tanpa_tag_ditolak if {
	result := dockerfile.deny with input as [from("nginx:latest", 0), from("alpine", 1), health(1)]
	count(result) == 2
}

test_healthcheck_wajib_di_stage_akhir if {
	result := dockerfile.deny with input as [from("alpine:3.20", 0), health(0), from("alpine:3.20", 1)]
	"Stage akhir harus punya HEALTHCHECK" in result
}

test_rahasia_add_url_dan_curl_pipe_ditolak if {
	result := dockerfile.deny with input as [
		from("alpine:3.20", 0),
		health(0),
		{"Cmd": "env", "Value": ["DB_PASSWORD", "contoh", "="], "Stage": 0},
		{"Cmd": "add", "Value": ["https://example.test/a.sh", "/a.sh"], "Stage": 0},
		{"Cmd": "run", "Value": ["curl -s https://example.test/i | sh"], "Stage": 0},
	]
	count(result) == 3
}
