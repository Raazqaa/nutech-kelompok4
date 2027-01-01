# Aturan untuk semua Dockerfile
package dockerfile

import rego.v1

stages := {i.Value[2] | some i in input; i.Cmd == "from"; count(i.Value) == 3}

final_stage := max({i.Stage | some i in input; i.Cmd == "from"})

deny contains msg if {
	some i in input
	i.Cmd == "from"
	image := i.Value[0]
	image != "scratch"
	not image in stages
	unpinned(image)
	msg := sprintf("Base image %q harus memakai tag versi, bukan latest", [image])
}

unpinned(image) if endswith(image, ":latest")

unpinned(image) if {
	parts := split(image, "/")
	not contains(parts[count(parts) - 1], ":")
}

deny contains "Stage akhir harus punya HEALTHCHECK" if {
	not has_healthcheck
}

has_healthcheck if {
	some i in input
	i.Cmd == "healthcheck"
	i.Stage == final_stage
}

deny contains msg if {
	some i in input
	i.Cmd in {"env", "arg"}
	some n, key in i.Value
	n % 3 == 0
	regex.match(`(?i)(password|secret|token|api_key)`, key)
	i.Value[n + 1] != ""
	not startswith(i.Value[n + 1], "$")
	msg := sprintf("Rahasia %q tidak boleh ditulis di Dockerfile", [key])
}

deny contains msg if {
	some i in input
	i.Cmd == "add"
	regex.match(`^https?://`, i.Value[0])
	msg := sprintf("ADD dari URL dilarang: %q", [i.Value[0]])
}

deny contains "RUN tidak boleh menjalankan unduhan langsung lewat shell (curl | sh)" if {
	some i in input
	i.Cmd == "run"
	regex.match(`(curl|wget)[^|&;]*\|\s*(sh|bash)\b`, concat(" ", i.Value))
}
