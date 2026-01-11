<?php
// Página para diagnosticar la respuesta de la API
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug API Response - Diagnóstico Completo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .error { background: #f8d7da; border-color: #f5c6cb; }
        .info { background: #d1ecf1; border-color: #bee5eb; }
        button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover { background: #0056b3; }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
            max-height: 400px;
            overflow-y: auto;
        }
        .raw-response {
            background: #000;
            color: #0f0;
            font-family: monospace;
            padding: 15px;
            border-radius: 5px;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Debug API Response - Diagnóstico Completo</h1>
        <p>Esta página te ayudará a diagnosticar exactamente qué está devolviendo la API.</p>
        
        <div class="test-section info">
            <h3>📋 Información del Sistema</h3>
            <p><strong>URL de la API:</strong> <span id="api-url">./api/preinscripciones.php</span></p>
            <p><strong>Método:</strong> POST</p>
            <p><strong>Content-Type:</strong> multipart/form-data</p>
        </div>

        <div class="test-section">
            <h3>🌐 Prueba 1: Respuesta GET (Sin datos)</h3>
            <button onclick="testGetResponse()">Probar Respuesta GET</button>
            <div id="get-result"></div>
        </div>

        <div class="test-section">
            <h3>📤 Prueba 2: Respuesta POST (Con datos de prueba)</h3>
            <button onclick="testPostResponse()">Probar Respuesta POST</button>
            <div id="post-result"></div>
        </div>

        <div class="test-section">
            <h3>🔍 Prueba 3: Respuesta Raw (Sin parsear JSON)</h3>
            <button onclick="testRawResponse()">Probar Respuesta Raw</button>
            <div id="raw-result"></div>
        </div>

        <div class="test-section">
            <h3>📊 Prueba 4: Headers de Respuesta</h3>
            <button onclick="testHeaders()">Probar Headers</button>
            <div id="headers-result"></div>
        </div>

        <div class="test-section">
            <h3>⚡ Prueba 5: API Simple de Prueba</h3>
            <button onclick="testSimpleAPI()">Probar API Simple</button>
            <div id="simple-api-result"></div>
        </div>

        <div class="test-section">
            <h3>🔍 Prueba 6: Diagnóstico Completo</h3>
            <button onclick="testCompleteDiagnostic()">Ejecutar Diagnóstico Completo</button>
            <div id="complete-result"></div>
        </div>
    </div>

    <script>
        async function testGetResponse() {
            const resultDiv = document.getElementById('get-result');
            resultDiv.innerHTML = '<p>Probando...</p>';
            
            try {
                const response = await fetch('./api/preinscripciones.php', {
                    method: 'GET'
                });
                
                const responseText = await response.text();
                const contentType = response.headers.get('content-type');
                
                resultDiv.innerHTML = `
                    <div class="info">
                        <h4>✅ Respuesta GET Recibida</h4>
                        <p><strong>Status:</strong> ${response.status} ${response.statusText}</p>
                        <p><strong>Content-Type:</strong> ${contentType}</p>
                        <p><strong>Longitud:</strong> ${responseText.length} caracteres</p>
                        <h5>Respuesta completa:</h5>
                        <pre>${responseText}</pre>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">
                        <h4>❌ Error en GET</h4>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }

        async function testPostResponse() {
            const resultDiv = document.getElementById('post-result');
            resultDiv.innerHTML = '<p>Probando...</p>';
            
            try {
                const formData = new FormData();
                formData.append('nombre_estudiante', 'Test Debug');
                formData.append('documento_estudiante', 'DEBUG' + Date.now());
                formData.append('colegio_id', '12');
                formData.append('grado', '5');
                formData.append('nombre_acudiente', 'Acudiente Debug');
                formData.append('telefono_acudiente', '3001234567');
                formData.append('email_acudiente', 'debug' + Date.now() + '@test.com');
                formData.append('direccion', 'Dirección de debug');
                formData.append('observaciones', 'Prueba de debug');
                
                const response = await fetch('./api/preinscripciones.php', {
                    method: 'POST',
                    body: formData
                });
                
                const responseText = await response.text();
                const contentType = response.headers.get('content-type');
                
                let jsonData = null;
                let jsonError = null;
                
                try {
                    jsonData = JSON.parse(responseText);
                } catch (e) {
                    jsonError = e.message;
                }
                
                resultDiv.innerHTML = `
                    <div class="info">
                        <h4>✅ Respuesta POST Recibida</h4>
                        <p><strong>Status:</strong> ${response.status} ${response.statusText}</p>
                        <p><strong>Content-Type:</strong> ${contentType}</p>
                        <p><strong>Longitud:</strong> ${responseText.length} caracteres</p>
                        
                        ${jsonError ? `
                            <div class="error">
                                <h5>❌ Error Parseando JSON:</h5>
                                <p><strong>Error:</strong> ${jsonError}</p>
                            </div>
                        ` : `
                            <div class="success">
                                <h5>✅ JSON Válido:</h5>
                                <pre>${JSON.stringify(jsonData, null, 2)}</pre>
                            </div>
                        `}
                        
                        <h5>Respuesta Raw:</h5>
                        <div class="raw-response">${responseText}</div>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">
                        <h4>❌ Error en POST</h4>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }

        async function testRawResponse() {
            const resultDiv = document.getElementById('raw-result');
            resultDiv.innerHTML = '<p>Probando...</p>';
            
            try {
                const response = await fetch('./api/preinscripciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'test=raw'
                });
                
                const responseText = await response.text();
                
                resultDiv.innerHTML = `
                    <div class="info">
                        <h4>✅ Respuesta Raw Recibida</h4>
                        <p><strong>Status:</strong> ${response.status} ${response.statusText}</p>
                        <p><strong>Longitud:</strong> ${responseText.length} caracteres</p>
                        <h5>Respuesta completa (sin procesar):</h5>
                        <div class="raw-response">${responseText}</div>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">
                        <h4>❌ Error en Raw</h4>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }

        async function testHeaders() {
            const resultDiv = document.getElementById('headers-result');
            resultDiv.innerHTML = '<p>Probando...</p>';
            
            try {
                const response = await fetch('./api/preinscripciones.php', {
                    method: 'OPTIONS'
                });
                
                const headers = {};
                response.headers.forEach((value, key) => {
                    headers[key] = value;
                });
                
                resultDiv.innerHTML = `
                    <div class="info">
                        <h4>✅ Headers Recibidos</h4>
                        <pre>${JSON.stringify(headers, null, 2)}</pre>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">
                        <h4>❌ Error en Headers</h4>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }

        async function testSimpleAPI() {
            const resultDiv = document.getElementById('simple-api-result');
            resultDiv.innerHTML = '<p>Probando API simple...</p>';
            
            try {
                const formData = new FormData();
                formData.append('nombre_estudiante', 'Test Simple');
                formData.append('documento_estudiante', 'SIMPLE' + Date.now());
                formData.append('colegio_id', '12');
                
                const response = await fetch('./api/test_simple.php', {
                    method: 'POST',
                    body: formData
                });
                
                const responseText = await response.text();
                const contentType = response.headers.get('content-type');
                
                let jsonData = null;
                let jsonError = null;
                
                try {
                    jsonData = JSON.parse(responseText);
                } catch (e) {
                    jsonError = e.message;
                }
                
                resultDiv.innerHTML = `
                    <div class="info">
                        <h4>✅ API Simple Probada</h4>
                        <p><strong>Status:</strong> ${response.status} ${response.statusText}</p>
                        <p><strong>Content-Type:</strong> ${contentType}</p>
                        <p><strong>Longitud:</strong> ${responseText.length} caracteres</p>
                        
                        ${jsonError ? `
                            <div class="error">
                                <h5>❌ Error Parseando JSON:</h5>
                                <p><strong>Error:</strong> ${jsonError}</p>
                            </div>
                        ` : `
                            <div class="success">
                                <h5>✅ JSON Válido:</h5>
                                <pre>${JSON.stringify(jsonData, null, 2)}</pre>
                            </div>
                        `}
                        
                        <h5>Respuesta Raw:</h5>
                        <div class="raw-response">${responseText}</div>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">
                        <h4>❌ Error en API Simple</h4>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }

        async function testCompleteDiagnostic() {
            const resultDiv = document.getElementById('complete-result');
            resultDiv.innerHTML = '<p>Ejecutando diagnóstico completo...</p>';
            
            let diagnosticResults = [];
            
            // Prueba 1: Verificar si el archivo existe
            try {
                const response = await fetch('./api/preinscripciones.php', { method: 'HEAD' });
                diagnosticResults.push(`✅ Archivo API existe (Status: ${response.status})`);
            } catch (error) {
                diagnosticResults.push(`❌ Archivo API no encontrado: ${error.message}`);
            }
            
            // Prueba 2: Verificar respuesta GET
            try {
                const response = await fetch('./api/preinscripciones.php', { method: 'GET' });
                const text = await response.text();
                diagnosticResults.push(`✅ GET funciona (Status: ${response.status}, Length: ${text.length})`);
                
                if (text.includes('error') || text.includes('Error')) {
                    diagnosticResults.push(`⚠️ GET contiene errores en la respuesta`);
                }
            } catch (error) {
                diagnosticResults.push(`❌ GET falló: ${error.message}`);
            }
            
            // Prueba 3: Verificar respuesta POST simple
            try {
                const formData = new FormData();
                formData.append('test', 'simple');
                
                const response = await fetch('./api/preinscripciones.php', {
                    method: 'POST',
                    body: formData
                });
                
                const text = await response.text();
                diagnosticResults.push(`✅ POST funciona (Status: ${response.status}, Length: ${text.length})`);
                
                // Verificar si es JSON válido
                try {
                    JSON.parse(text);
                    diagnosticResults.push(`✅ Respuesta es JSON válido`);
                } catch (e) {
                    diagnosticResults.push(`❌ Respuesta NO es JSON válido: ${e.message}`);
                    diagnosticResults.push(`📄 Respuesta actual: "${text.substring(0, 200)}..."`);
                }
            } catch (error) {
                diagnosticResults.push(`❌ POST falló: ${error.message}`);
            }
            
            resultDiv.innerHTML = `
                <div class="info">
                    <h4>🔍 Diagnóstico Completo</h4>
                    <ul>
                        ${diagnosticResults.map(result => `<li>${result}</li>`).join('')}
                    </ul>
                </div>
            `;
        }
    </script>
</body>
</html> 