import http from 'node:http';

const listenPort = Number.parseInt(process.env.WHATS_PROXY_PORT ?? '3334', 10);
const targetHost = process.env.WHATS_PROXY_HOST ?? '172.20.50.70';
const targetPort = Number.parseInt(process.env.WHATS_PROXY_TARGET_PORT ?? '3333', 10);

const server = http.createServer((request, response) => {
  const proxyRequest = http.request(
    {
      host: targetHost,
      port: targetPort,
      method: request.method,
      path: request.url,
      headers: {
        ...request.headers,
        host: `${targetHost}:${targetPort}`,
      },
    },
    (proxyResponse) => {
      response.writeHead(proxyResponse.statusCode ?? 502, proxyResponse.headers);
      proxyResponse.pipe(response);
    },
  );

  proxyRequest.on('error', (error) => {
    response.writeHead(502, { 'Content-Type': 'application/json' });
    response.end(
      JSON.stringify({
        success: false,
        error: error.message,
      }),
    );
  });

  request.pipe(proxyRequest);
});

server.listen(listenPort, '0.0.0.0', () => {
  console.log(
    `Whats proxy ouvindo em http://0.0.0.0:${listenPort} -> http://${targetHost}:${targetPort}`,
  );
});
