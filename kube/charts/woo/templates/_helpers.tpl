{{- define "woo.fullname" -}}
woo-{{ .Values.tenant }}
{{- end }}

{{/* Call with (list $ "publicationApi"): woo-<tenant>-publication-api. */}}
{{- define "woo.componentName" -}}
{{- $root := index . 0 -}}
{{- include "woo.fullname" $root }}-{{ kebabcase (index . 1) }}
{{- end }}

{{- define "woo.chart" -}}
{{ .Chart.Name }}-{{ .Chart.Version | replace "+" "_" }}
{{- end }}

{{/* Call with (list $ "public"). */}}
{{- define "woo.selectorLabels" -}}
{{- $root := index . 0 -}}
app.kubernetes.io/name: {{ $root.Chart.Name }}
app.kubernetes.io/instance: {{ $root.Release.Name }}
app.kubernetes.io/component: {{ kebabcase (index . 1) }}
{{- end }}

{{/* Call with (list $ "public"). */}}
{{- define "woo.labels" -}}
{{- $root := index . 0 -}}
{{ include "woo.selectorLabels" . }}
app.kubernetes.io/version: {{ include "woo.tag" $root | quote }}
app.kubernetes.io/part-of: woo
app.kubernetes.io/managed-by: {{ $root.Release.Service }}
helm.sh/chart: {{ include "woo.chart" $root }}
woo.minvws.nl/tenant: {{ $root.Values.tenant }}
{{- end }}

{{- define "woo.tag" -}}
{{ .Values.image.tag | default .Chart.AppVersion }}
{{- end }}

{{/*
Call with (list $ "publicationApi"): <registry>/publication-api-<tenant>:<tag>, the same names as image_name() in
docker/docker-bake.hcl.
*/}}
{{- define "woo.image" -}}
{{- $root := index . 0 -}}
{{ $root.Values.image.registry }}/{{ kebabcase (index . 1) }}-{{ $root.Values.tenant }}:{{ include "woo.tag" $root }}
{{- end }}

{{/* Call with (list $ "public"): the shared podSecurityContext with the component's merged over it. */}}
{{- define "woo.podSecurityContext" -}}
{{- $root := index . 0 -}}
{{- $component := index $root.Values.components (index . 1) -}}
{{- toYaml (mergeOverwrite (deepCopy $root.Values.podSecurityContext) ($component.podSecurityContext | default dict)) }}
{{- end }}

{{/* Call with (list $ <hosts>): the hosts through tpl, so "public-{{ .Values.tenant }}.localhost" works. A JSON array. */}}
{{- define "woo.tplList" -}}
{{- $root := index . 0 -}}
{{- $out := list -}}
{{- range index . 1 -}}
{{- $out = append $out (tpl . $root) -}}
{{- end -}}
{{ $out | toJson }}
{{- end }}

{{- define "woo.hosts" -}}
{{- include "woo.tplList" (list . (concat .Values.hosts.public .Values.hosts.admin .Values.hosts.publicationApi)) | fromJsonArray | uniq | toJson }}
{{- end }}

{{/* TenantResolver matches the raw Host header, port included, in the format host=tenant,host=tenant. */}}
{{- define "woo.hostMapping" -}}
{{- $tenant := .Values.tenant -}}
{{- $mappings := list -}}
{{- range concat (include "woo.hosts" . | fromJsonArray) (include "woo.tplList" (list . .Values.extraHostMappings) | fromJsonArray) | uniq -}}
{{- $mappings = append $mappings (printf "%s=%s" . $tenant) -}}
{{- end -}}
{{ join "," $mappings }}
{{- end }}

{{/* Symfony compares the host without the port, so the extra mappings aren't needed here. */}}
{{- define "woo.trustedHosts" -}}
{{- $patterns := list -}}
{{- range include "woo.hosts" . | fromJsonArray -}}
{{- $patterns = append $patterns (printf "^%s$" (regexQuoteMeta .)) -}}
{{- end -}}
{{ join "," $patterns }}
{{- end }}

{{/* The ConfigMap data: env through tpl, plus the host mapping and, unless env sets it, TRUSTED_HOSTS. */}}
{{- define "woo.configData" -}}
{{- $data := dict "HTTP_HOST_TO_TENANT_MAPPING" (include "woo.hostMapping" .) "TRUSTED_HOSTS" (include "woo.trustedHosts" .) -}}
{{- range $name, $value := .Values.env -}}
{{- $_ := set $data $name (tpl (toString $value) $) -}}
{{- end -}}
{{ toYaml $data }}
{{- end }}

{{/* The Secret the pods load: existingSecret, else the chart's own when secretEnv has values, else nothing. */}}
{{- define "woo.secretName" -}}
{{- if .Values.existingSecret -}}
{{ .Values.existingSecret }}
{{- else if .Values.secretEnv -}}
{{ include "woo.fullname" . }}
{{- end }}
{{- end }}

{{/*
A hook Job that runs a script in the image of a component, with the env of the release. Call with (dict "root" $
"name" "migrate" "component" "admin" "hook" "pre-install,pre-upgrade" "weight" 0 "script" "bin/console …").
*/}}
{{- define "woo.hookJob" -}}
{{- $root := .root -}}
apiVersion: batch/v1
kind: Job
metadata:
  name: {{ include "woo.componentName" (list $root .name) }}
  labels: {{- include "woo.labels" (list $root .name) | nindent 4 }}
  annotations:
    helm.sh/hook: {{ .hook }}
    helm.sh/hook-weight: {{ .weight | quote }}
    helm.sh/hook-delete-policy: before-hook-creation,hook-succeeded
spec:
  # Rides out a backing service that is still starting.
  backoffLimit: 10
  activeDeadlineSeconds: 900
  template:
    metadata:
      labels: {{- include "woo.labels" (list $root .name) | nindent 8 }}
      annotations:
        kubectl.kubernetes.io/default-container: {{ .name }}
    spec:
      restartPolicy: Never
      automountServiceAccountToken: false
      securityContext: {{- include "woo.podSecurityContext" (list $root .component) | nindent 8 }}
      {{- with $root.Values.image.pullSecrets }}
      imagePullSecrets: {{- toYaml . | nindent 8 }}
      {{- end }}
      initContainers: {{- include "woo.phpInitContainers" (list $root .component) | nindent 8 }}
      containers:
        - name: {{ .name }}
          image: {{ include "woo.image" (list $root .component) }}
          imagePullPolicy: {{ $root.Values.image.pullPolicy }}
          command: [sh, -ec]
          args:
            - {{ .script | quote }}
          envFrom:
            - configMapRef:
                name: {{ include "woo.fullname" $root }}
            {{- with include "woo.secretName" $root }}
            - secretRef:
                name: {{ . }}
            {{- end }}
          securityContext: {{- toYaml $root.Values.securityContext | nindent 12 }}
          volumeMounts: {{- include "woo.phpVolumeMounts" (list $root .component) | nindent 12 }}
      volumes: {{- include "woo.phpVolumes" $root | nindent 8 }}
{{- end }}

{{/* The warmed cache pools of a PHP image, per tenant and application. Call with (list $ "publicationApi"). */}}
{{- define "woo.poolsPath" -}}
{{- $root := index . 0 -}}
/var/www/html/var/cache/prod/{{ $root.Values.tenant }}/{{ snakecase (index . 1) }}/pools
{{- end }}

{{/*
The paths a PHP image writes to, so the rest of the filesystem can be read-only. The working copy is always local, the
cache pools are filled from the image by the init container below. Call with (list $ "public").
*/}}
{{- define "woo.phpVolumeMounts" -}}
- name: writable
  mountPath: /tmp
  subPath: tmp
- name: writable
  mountPath: /home/woopie/cache
  subPath: home-cache
- name: writable
  mountPath: /var/www/html/var/log
  subPath: log
- name: writable
  mountPath: /var/www/html/var/working_copy
  subPath: working-copy
- name: writable
  mountPath: {{ include "woo.poolsPath" . }}
  subPath: pools
{{- if has (index . 1) (list "admin" "public" "publicationApi") }}
- name: writable
  mountPath: /var/run/apache2
  subPath: apache-run
- name: writable
  mountPath: /var/lock/apache2
  subPath: apache-lock
{{- end }}
{{- end }}

{{- define "woo.phpVolumes" -}}
- name: writable
  emptyDir: {}
{{- end }}

{{/* Copies the warmed cache pools of the image into the writable volume. Call with (list $ "public"). */}}
{{- define "woo.phpInitContainers" -}}
{{- $root := index . 0 -}}
- name: cache-pools
  image: {{ include "woo.image" . }}
  imagePullPolicy: {{ $root.Values.image.pullPolicy }}
  # Not cp -a: that would also set the times of the volume's own directory, which belongs to root.
  command: [sh, -ec, 'cp -R {{ include "woo.poolsPath" . }}/. /writable/pools/']
  volumeMounts:
    - name: writable
      mountPath: /writable/pools
      subPath: pools
  securityContext: {{- toYaml $root.Values.securityContext | nindent 4 }}
{{- end }}
