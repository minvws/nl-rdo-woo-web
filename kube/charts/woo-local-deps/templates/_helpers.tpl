{{/* Call with (list $ "postgres"). */}}
{{- define "deps.selectorLabels" -}}
{{- $root := index . 0 -}}
app.kubernetes.io/name: {{ index . 1 }}
app.kubernetes.io/instance: {{ $root.Release.Name }}
{{- end }}

{{/* Call with (list $ "postgres"). */}}
{{- define "deps.labels" -}}
{{- $root := index . 0 -}}
{{ include "deps.selectorLabels" . }}
app.kubernetes.io/part-of: woo-local-deps
app.kubernetes.io/managed-by: {{ $root.Release.Service }}
helm.sh/chart: {{ $root.Chart.Name }}-{{ $root.Chart.Version | replace "+" "_" }}
{{- end }}

{{/* A ReadWriteOnce claim on the default StorageClass (local-path in k3s). Call with the size. */}}
{{- define "deps.dataClaim" -}}
- metadata:
    name: data
  spec:
    accessModes: [ReadWriteOnce]
    resources:
      requests:
        storage: {{ . }}
{{- end }}
