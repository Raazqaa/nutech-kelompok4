pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
        buildDiscarder(logRotator(numToKeepStr: '10'))
    }

    environment {
        IMAGE_REGISTRY   = 'localhost:5000'
        IMAGE_NAME       = "${IMAGE_REGISTRY}/lelangsisa-app"
        APP_VERSION      = "${env.BRANCH_NAME}-${env.BUILD_NUMBER}"
        SONAR_HOST_URL   = 'http://sonarqube:9000'
        STAGING_HEALTH   = 'http://staging-nginx/health'
        PROD_HEALTH      = 'http://production-nginx/health'
        PROJECT_ROOT     = "${env.WORKSPACE}"
        STATE_DIR        = '/var/jenkins_home/deploy-state'
    }

    parameters {
        booleanParam(name: 'SIMULASI_GAGAL', defaultValue: false, description: 'Demo rollback: anggap health check production gagal')
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                script {
                    env.GIT_SHORT_SHA = sh(script: 'git rev-parse --short HEAD', returnStdout: true).trim()
                }
            }
            post {
                failure {
                    script { notifyDiscord('Checkout', 'FAILURE', 'Gagal mengambil source code dari repository.') }
                }
            }
        }

        stage('Build') {
            steps {
                sh """
                    docker build --target production \
                        -t ${IMAGE_NAME}:${APP_VERSION} \
                        -t ${IMAGE_NAME}:latest \
                        -f docker/app/Dockerfile .
                """
            }
            post {
                failure {
                    script { notifyDiscord('Build', 'FAILURE', 'Gagal build Docker image LelangSisa.') }
                }
            }
        }

        stage('Unit Test') {
            steps {
                sh '''
                    mkdir -p app/coverage
                    docker run --rm \
                        --volumes-from "$(hostname)" \
                        -w "${WORKSPACE}/app" \
                        -e COMPOSER_ALLOW_SUPERUSER=1 \
                        -e APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" \
                        php:8.3-cli-alpine sh -c '
                            apk add --no-cache $PHPIZE_DEPS sqlite-dev linux-headers git unzip >/dev/null 2>&1 &&
                            pecl install pcov >/dev/null 2>&1 &&
                            docker-php-ext-enable pcov >/dev/null 2>&1 &&
                            docker-php-ext-install pdo_sqlite >/dev/null 2>&1 &&
                            curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer >/dev/null 2>&1 &&
                            composer install --no-interaction --prefer-dist --no-progress &&
                            php -d pcov.enabled=1 -d pcov.directory=app ./vendor/bin/pest \
                                --coverage --min=70 \
                                --coverage-clover=coverage/clover.xml \
                                --log-junit=coverage/junit.xml
                        '
                '''
            }
            post {
                always {
                    junit allowEmptyResults: true, testResults: 'app/coverage/junit.xml'
                }
                failure {
                    script { notifyDiscord('Unit Test', 'FAILURE', 'Unit test gagal atau code coverage < 70%.') }
                }
            }
        }

        stage('SAST SonarQube') {
            steps {
                withCredentials([string(credentialsId: 'sonarqube-token', variable: 'SONAR_TOKEN')]) {
                    sh """
                        sonar-scanner \
                            -Dproject.settings=app/sonar-project.properties \
                            -Dsonar.projectBaseDir=app \
                            -Dsonar.host.url=${SONAR_HOST_URL} \
                            -Dsonar.token=\${SONAR_TOKEN} \
                            -Dsonar.qualitygate.wait=true \
                            -Dsonar.qualitygate.timeout=300
                    """
                }
            }
            post {
                failure {
                    script { notifyDiscord('SAST SonarQube', 'FAILURE', 'Quality Gate SonarQube tidak lulus (bug BLOCKER/CRITICAL, coverage < 70%, atau duplikasi >= 15%).') }
                }
            }
        }

        stage('Archive Artifact') {
            steps {
                sh """
                    docker push ${IMAGE_NAME}:${APP_VERSION}
                    docker push ${IMAGE_NAME}:latest
                    mkdir -p artifacts
                    printf '{"image":"%s:%s","commit":"%s","build":"%s"}\n' \
                        "${IMAGE_NAME}" "${APP_VERSION}" "${env.GIT_SHORT_SHA}" "${env.BUILD_NUMBER}" \
                        > artifacts/build-info.json
                """
                archiveArtifacts artifacts: 'artifacts/build-info.json,app/coverage/clover.xml,app/coverage/junit.xml', fingerprint: true
            }
            post {
                failure {
                    script { notifyDiscord('Archive Artifact', 'FAILURE', 'Gagal push image ke registry atau arsip artifact.') }
                }
            }
        }

        stage('Deploy Staging') {
            when { anyOf { branch 'develop'; branch 'main' } }
            steps {
                withCredentials([file(credentialsId: 'ansible-vault-password', variable: 'VAULT_PASS_FILE')]) {
                    sh """
                        cd ansible
                        PROJECT_ROOT="${PROJECT_ROOT}" IMAGE_REGISTRY="${IMAGE_REGISTRY}" STATE_DIR="${STATE_DIR}" \
                        HEALTH_CHECK_URL="${STAGING_HEALTH}" \
                        ansible-playbook deploy.yml \
                            -i inventory/staging/hosts.ini \
                            -e app_version=${APP_VERSION} \
                            -e @group_vars/all_vault.yml \
                            --vault-password-file "\${VAULT_PASS_FILE}"
                    """
                }
            }
            post {
                failure {
                    script { notifyDiscord('Deploy Staging', 'FAILURE', 'Ansible deploy ke staging gagal.') }
                }
            }
        }

        stage('Health Check Staging') {
            when { anyOf { branch 'develop'; branch 'main' } }
            steps {
                script {
                    checkHealthWithRetry(env.STAGING_HEALTH, 3, 30)
                }
            }
            post {
                failure {
                    script { notifyDiscord('Health Check Staging', 'FAILURE', 'Endpoint /health staging bukan HTTP 200 setelah 3x percobaan (jeda 30 detik).') }
                }
            }
        }

        stage('Production Gate') {
            when {
                branch 'main'
            }
            steps {
                timeout(time: 30, unit: 'MINUTES') {
                    input message: "Deploy LelangSisa versi ${env.APP_VERSION} ke PRODUCTION?",
                          ok: 'Approve Production Deploy'
                }
            }
            post {
                failure {
                    script { notifyDiscord('Production Gate', 'FAILURE', 'Persetujuan manual production ditolak atau timeout.') }
                }
            }
        }

        stage('Deploy Production') {
            when {
                branch 'main'
            }
            steps {
                catchError(buildResult: 'FAILURE', stageResult: 'FAILURE') {
                  script {
                    try {
                        withCredentials([file(credentialsId: 'ansible-vault-password', variable: 'VAULT_PASS_FILE')]) {
                            sh """
                                cd ansible
                                PROJECT_ROOT="${PROJECT_ROOT}" IMAGE_REGISTRY="${IMAGE_REGISTRY}" STATE_DIR="${STATE_DIR}" \
                                HEALTH_CHECK_URL="${PROD_HEALTH}" \
                                ansible-playbook deploy.yml \
                                    -i inventory/production/hosts.ini \
                                    -e app_version=${APP_VERSION} \
                                    -e @group_vars/all_vault.yml \
                                    --vault-password-file "\${VAULT_PASS_FILE}"
                            """
                        }
                        checkHealthWithRetry(env.PROD_HEALTH, 3, 30)
                        if (params.SIMULASI_GAGAL) { error('Simulasi: health check production gagal') }
                    } catch (err) {
                        env.NEED_ROLLBACK = 'true'
                        throw err
                    }
                  }
                }
            }
            post {
                failure {
                    script { notifyDiscord('Deploy Production', 'FAILURE', 'Deploy atau health check production gagal. Memicu rollback otomatis.') }
                }
            }
        }

                stage('Rollback Production') {
            when {
                expression { return env.NEED_ROLLBACK == 'true' }
            }
            steps {
                withCredentials([file(credentialsId: 'ansible-vault-password', variable: 'VAULT_PASS_FILE')]) {
                    sh """
                        cd ansible
                        PROJECT_ROOT="${PROJECT_ROOT}" IMAGE_REGISTRY="${IMAGE_REGISTRY}" STATE_DIR="${STATE_DIR}" \
                        HEALTH_CHECK_URL="${PROD_HEALTH}" \
                        ansible-playbook deploy.yml \
                            -i inventory/production/hosts.ini \
                            -e rollback=true \
                            -e app_version=${APP_VERSION} \
                            -e @group_vars/all_vault.yml \
                            --vault-password-file "\${VAULT_PASS_FILE}"
                    """
                }
                script { env.ROLLBACK_OK = 'true' }
            }
            post {
                failure {
                    script {
                        if (env.ROLLBACK_OK == 'true') {
                            notifyDiscord('Rollback Production', 'WARNING', 'Production berhasil di-rollback ke versi sebelumnya.')
                        } else {
                            notifyDiscord('Rollback Production', 'FAILURE', 'KRITIS: Rollback otomatis production gagal! Perlu intervensi manual.')
                        }
                    }
                }
            }
        }
    }

    post {
        success {
            script { notifyDiscord('Pipeline Selesai', 'SUCCESS', "Build #${env.BUILD_NUMBER} (${env.APP_VERSION}) berhasil penuh.") }
        }
        failure {
            script { notifyDiscord('Pipeline Gagal', 'FAILURE', "Build #${env.BUILD_NUMBER} gagal. Cek log: ${env.BUILD_URL}") }
        }
    }
}

def checkHealthWithRetry(String url, int maxAttempts, int delaySeconds) {
    for (int i = 1; i <= maxAttempts; i++) {
        def code = sh(script: "curl -s -o /dev/null -w '%{http_code}' ${url} || echo 000", returnStdout: true).trim()
        echo "Health check attempt ${i}/${maxAttempts} (${url}) -> HTTP ${code}"
        if (code == '200') {
            return
        }
        if (i < maxAttempts) {
            sleep time: delaySeconds, unit: 'SECONDS'
        }
    }
    error("Health check gagal: ${url} tidak mengembalikan HTTP 200 setelah ${maxAttempts} percobaan.")
}

def notifyDiscord(String stageName, String status, String message) {
    try {
        withCredentials([string(credentialsId: 'discord-webhook-url', variable: 'DISCORD_WEBHOOK')]) {
            def color = status == 'SUCCESS' ? 3066993 : (status == 'WARNING' ? 15105570 : 15158332)
            def payload = """{"embeds":[{"title":"[${status}] LelangSisa — ${stageName}","description":"${message}\\nBuild: #${env.BUILD_NUMBER}","color":${color}}]}"""
            sh """curl -sf -H "Content-Type: application/json" -d '${payload}' "\${DISCORD_WEBHOOK}" || true"""
        }
    } catch (err) {
        echo "Notifikasi Discord dilewati (credential belum diset): ${err.message}"
    }
}
