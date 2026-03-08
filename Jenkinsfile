pipeline {
         agent any
         options {
             buildDiscarder(logRotator(artifactNumToKeepStr: '10'))
         }
         stages {
             stage ('BuildPMMP') {
                steps {
                    sh 'chmod +x scripts/build-pmmp.sh'
                    sh 'scripts/build-pmmp.sh'
                }
             }
             stage ('VirionInject') {
                   steps {
                       sh 'chmod +x scripts/virion-inject.sh'
                       sh 'scripts/virion-inject.sh'
                   }
                   post {
                       success {
                           archiveArtifacts artifacts: 'BuildServerTools-PM.phar', fingerprint: true
                       }
                   }
             }
         }
         post {
             always {
                 deleteDir()
                 discordSend(customAvatarUrl: "https://i.imgur.com/kEaewDN.png", webhookURL: "https://discord.com/api/webhooks/", description: "**Build:** ${env.BUILD_NUMBER}\n**Status:** Success\n\n**Changes:**\n${env.BUILD_URL}", footer: "Fallentech Build System", link: "${env.BUILD_URL}", successful: true, title: "Build Success: BuildServerTools-PM", unstable: false, result: "SUCCESS")
             }
         }
     }