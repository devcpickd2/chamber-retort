<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$pdo = new PDO(
    "mysql:host=localhost;dbname=iot_ckd;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$action = $_GET['action'] ?? 'realtime';

$map = [
    'RT0201' => ['id'=>1,'name'=>'Chamber 1'],
    'RT0205' => ['id'=>2,'name'=>'Chamber 2'],
    'RT0202' => ['id'=>3,'name'=>'Chamber 3']
];

function statusTemp($t){
    if($t <= 50) return 'idle';
    if($t < 118) return 'heating';
    if($t <= 122) return 'holding';
    return 'alarm';
}

if($action==='realtime'){
    global $pdo,$map;

    $sql="SELECT sensor_code,value,timestamp
          FROM sensor_realtime
          WHERE sensor_code IN ('RT0201','RT0205','RT0202')
          ORDER BY timestamp DESC";

    $rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    $out=[];
    foreach($rows as $r){
        if(isset($out[$r['sensor_code']])) continue;

        $m=$map[$r['sensor_code']];
        $temp=(float)$r['value'];

        $out[$r['sensor_code']] = [
            'machineId'=>$m['id'],
            'machineName'=>$m['name'],
            'machineCode'=>$r['sensor_code'],
            'temp'=>$temp,
            'status'=>statusTemp($temp),
            'timestamp'=>$r['timestamp']
        ];
    }

    echo json_encode(['success'=>true,'data'=>array_values($out)]);
    exit;
}

if($action==='history'){
    $sensor=$_GET['sensor'] ?? 'RT0201';

    $stmt=$pdo->prepare("
        SELECT value,timestamp
        FROM sensor_realtime
        WHERE sensor_code=?
        ORDER BY timestamp DESC
        LIMIT 100
    ");
    $stmt->execute([$sensor]);

    echo json_encode([
        'success'=>true,
        'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Invalid action']);
