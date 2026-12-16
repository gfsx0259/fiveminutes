{{- define "rider.env" -}}
- name: RIDER_POSTGRES_HOST
  value: {{ .Values.env.postgresHost | quote }}
- name: RIDER_POSTGRES_PORT
  value: {{ .Values.env.postgresPort | quote }}
- name: RIDER_REDIS_HOST
  value: {{ .Values.env.redisHost | quote }}
- name: RIDER_REDIS_PORT
  value: {{ .Values.env.redisPort | quote }}
- name: RIDER_CLICKHOUSE_HOST
  value: {{ .Values.env.clickhouseHost | quote }}
- name: RIDER_CLICKHOUSE_PORT
  value: {{ .Values.env.clickhousePort | quote }}
- name: RIDER_KAFKA_BROKERS
  value: {{ .Values.env.kafkaBrokers | quote }}
- name: RIDER_KRATOS_PUBLIC
  value: {{ .Values.env.kratosPublic | quote }}
- name: RIDER_KRATOS_ADMIN
  value: {{ .Values.env.kratosAdmin | quote }}
- name: RIDER_MAILER_DSN
  value: {{ .Values.env.mailerDsn | quote }}
{{- end -}}
