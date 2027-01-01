# Aturan untuk docker-compose.yml (stack aplikasi)
package compose

import rego.v1

# Service yang jalan terus; container sekali-jalan (restart "no") dikecualikan
long_running[name] := svc if {
	some name, svc in input.services
	object.get(svc, "restart", "") != "no"
}

deny contains msg if {
	some name, svc in long_running
	object.get(svc, "restart", "") != "unless-stopped"
	msg := sprintf("Service %s harus restart: unless-stopped", [name])
}

deny contains msg if {
	some name, svc in long_running
	not svc.healthcheck
	msg := sprintf("Service %s harus punya healthcheck", [name])
}

deny contains msg if {
	some name, svc in long_running
	not svc.mem_limit
	msg := sprintf("Service %s harus punya mem_limit", [name])
}

deny contains msg if {
	some name, svc in input.services
	svc.privileged == true
	msg := sprintf("Service %s tidak boleh privileged", [name])
}

deny contains msg if {
	some name, svc in input.services
	some volume in svc.volumes
	contains(volume, "docker.sock")
	msg := sprintf("Service %s tidak boleh memakai Docker socket", [name])
}

deny contains msg if {
	some name, svc in input.services
	endswith(svc.image, ":latest")
	msg := sprintf("Service %s tidak boleh memakai tag latest", [name])
}

# Password harus berupa referensi ${...} atau file, bukan nilai langsung
deny contains msg if {
	some name, svc in input.services
	some key, value in svc.environment
	regex.match(`(?i)(password|secret|token|app_key)`, key)
	not endswith(key, "_FILE")
	value != ""
	not startswith(value, "${")
	msg := sprintf("Service %s: %s tidak boleh ditulis langsung", [name, key])
}
