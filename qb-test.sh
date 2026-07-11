#!/bin/bash

echo "Starting CPU monitoring..."
top -b -i -d 1 -w 200 &> top_output.txt &
TOP_PID=$!

echo "Starting ab load test..."
ab -n 500 -c 100 \
   -T "application/json" \
   -H "Accept: application/json" \
   -H "Accept-Language: en-US,en;q=0.9,fa;q=0.8" \
   -H "Connection: keep-alive" \
   -H "Origin: http://qb.local" \
   -H "Referer: http://qb.local/query-builder?query=2" \
   -H "User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36" \
   -H "X-CSRF-TOKEN: WJfl0TVcyxiegzy8cyN2PZxapLpSbXxIimKtxyM3" \
   -H "Cookie: [your full cookie here]" \
   -p post_data.json \
   "http://qb.local/api/query-builder/execute?time=1783000844156"

echo "ab test complete. Stopping CPU monitoring..."
kill $TOP_PID

echo "Results saved to top_output.txt"
echo "CPU usage summary:"
grep "^%Cpu" top_output.txt
