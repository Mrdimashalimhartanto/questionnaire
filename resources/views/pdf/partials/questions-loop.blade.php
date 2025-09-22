 @php
     if (!isset($answers) || (!is_array($answers) && !($answers instanceof \Illuminate\Support\Collection))) {
         $answers = [];
     } elseif ($answers instanceof \Illuminate\Support\Collection) {
         $answers = $answers->toArray();
     }
     $norm = fn($s) => strtolower(trim((string) $s));
     $aliasYN = function ($s, $yes = 'yes', $no = 'no') {
         $x = strtolower(trim((string) $s));
         if (in_array($x, ['1', 'true', 'yes', 'y', 'iya', 'ya', 'setuju'], true)) {
             return $yes;
         }
         if (in_array($x, ['0', 'false', 'no', 'n', 'tidak', 'gak', 'enggak'], true)) {
             return $no;
         }
         return $x;
     };
     $toArray = function ($maybe) {
         if ($maybe instanceof \Illuminate\Support\Collection) {
             return $maybe->toArray();
         }
         if (is_string($maybe)) {
             $t = trim($maybe);
             if ($t !== '' && in_array($t[0], ['[', '{'])) {
                 $dec = json_decode($t, true);
                 if (json_last_error() === JSON_ERROR_NONE) {
                     return (array) $dec;
                 }
             }
             return array_map('trim', explode(',', $maybe));
         }
         return is_array($maybe) ? $maybe : [];
     };
 @endphp

 @foreach ($answers as $index => $item)
     @php
         $type = $item['type'] ?? null;
         $answer = $item['answer'] ?? '';
         $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
     @endphp
     <div style="margin-bottom:16pt;">
         <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

         @switch($type)
             @case('1')
                 <div class="box">{{ $answer }}</div>
             @break

             @case('2')
                 @php
                     try {
                         $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y');
                     } catch (\Exception $e) {
                         $formatted = $answer;
                     }
                 @endphp
                 <div class="box">{{ $formatted }}</div>
             @break

             @case('3')
                 @php
                     $rawOptions = $toArray($item['single_choice_options'] ?? ($item['options'] ?? []));
                     $options = [];
                     $valueToLabel = [];
                     foreach ($rawOptions as $row) {
                         if (is_array($row)) {
                             $label =
                                 $row['option_text'] ??
                                 ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
                             $value = $row['value'] ?? null;
                             $label = (string) $label;
                             if ($label !== '') {
                                 $options[] = $label;
                             }
                             if ($value !== null) {
                                 $valueToLabel[(string) $value] = $label;
                             }
                         } else {
                             $label = (string) $row;
                             if ($label !== '') {
                                 $options[] = $label;
                             }
                         }
                     }
                     $options = array_values(array_unique($options));
                     $rawVal =
                         $item['answer'] ??
                         ($item['answer_value'] ??
                             ($item['answer_text'] ??
                                 ($item['value'] ??
                                     ($item['selected_value'] ??
                                         ($item['selected_label'] ??
                                             ($item['selected'] ?? ($item['answer_index'] ?? ($answer ?? null))))))));
                     if (is_array($rawVal)) {
                         $ansValue = $rawVal['value'] ?? null;
                         $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
                         $currentRaw = $ansValue ?? ($ansLabel ?? '');
                     } else {
                         $currentRaw = is_bool($rawVal) ? ($rawVal ? 'ya' : 'tidak') : (string) $rawVal;
                     }
                     if ($currentRaw !== '' && is_numeric($currentRaw)) {
                         $idx = (int) $currentRaw;
                         if (isset($options[$idx])) {
                             $currentRaw = (string) $options[$idx];
                         } elseif ($idx > 0 && isset($options[$idx - 1])) {
                             $currentRaw = (string) $options[$idx - 1];
                         }
                     } else {
                         if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) {
                             $currentRaw = $valueToLabel[$currentRaw];
                         } elseif ($currentRaw !== '' && !empty($rawOptions) && is_array($rawOptions[0] ?? null)) {
                             foreach ($rawOptions as $row) {
                                 $lbl =
                                     $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                                 $val = $row['value'] ?? null;
                                 if ($val !== null && $norm($val) === $norm($currentRaw)) {
                                     $currentRaw = (string) $lbl;
                                     break;
                                 }
                             }
                         }
                     }
                     $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
                 @endphp
                 <div class="q-answers">
                     @forelse($options as $label)
                         @php $checked=$aliasYN($label,'ya','tidak')===$currentAliased; @endphp
                         <span class="radio-label"><span class="radio {{ $checked ? 'is-checked' : '' }}"></span><span
                                 class="radio-text">{{ $label !== '' ? $label : '-' }}</span></span>
                     @empty
                         @php
                             $isYes = $currentAliased === 'ya';
                             $isNo = $currentAliased === 'tidak';
                         @endphp
                         <span class="radio-label"><span class="radio {{ $isYes ? 'is-checked' : '' }}"></span><span
                                 class="radio-text">Ya</span></span>
                         <span class="radio-label"><span class="radio {{ $isNo ? 'is-checked' : '' }}"></span><span
                                 class="radio-text">Tidak</span></span>
                     @endforelse
                 </div>
             @break

             @case('4')
                 @php
                     $opts = [];
                     if (is_array($answer)) {
                         $opts = $answer;
                     } elseif (is_string($answer)) {
                         $decoded = json_decode($answer, true);
                         if (is_array($decoded) && isset($decoded[0]['option_text'])) {
                             $opts = $decoded;
                         } else {
                             $opts = array_map(
                                 fn($v) => ['option_text' => trim($v), 'selected' => true],
                                 explode(',', $answer),
                             );
                         }
                     }
                 @endphp
                 @foreach ($opts as $opt)
                     <label class="checkbox-label"><input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }}
                             disabled>
                         <span>{{ $opt['option_text'] ?? '-' }}</span></label><br>
                 @endforeach
             @break

             @case('5')
                 @php
                     $raw =
                         $item['yes_or_no_with_other_question'] ??
                         ($item['answer'] ?? ($item['answer_value'] ?? ($item['value'] ?? ($answer ?? null))));
                     $normYN = is_bool($raw) ? ($raw ? 'yes' : 'no') : $aliasYN($raw, 'yes', 'no');
                     $qYes = $item['question_additional'] ?? ($item['question_yes'] ?? null);
                     $aYes = $item['answer_additional'] ?? ($item['answer_yes'] ?? null);
                     $qNo = $item['question_additional_no'] ?? ($item['question_no'] ?? null);
                     $aNo = $item['answer_additional_no'] ?? ($item['answer_no'] ?? null);
                 @endphp
                 <div class="q-answers">
                     <span class="radio-label"><span class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}"></span><span
                             class="radio-text">Ya</span></span>
                     <span class="radio-label"><span class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}"></span><span
                             class="radio-text">Tidak</span></span>
                 </div>
                 @if ($normYN === 'yes')
                     <div class="q-additional">
                         <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                         <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                     </div>
                 @elseif($normYN === 'no')
                     <div class="q-additional">
                         <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                         <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                     </div>
                 @endif
             @break

             @case('6')
                 @php
                     $mainAnswer = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : (string) $answer;
                     $childQ =
                         $item['question_additional_type_with_child_question'] ??
                         ($item['child_question'] ?? ($item['question_additional'] ?? null));
                     $childTyp =
                         $item['question_additional_type_with_child_question_options'] ??
                         ($item['child_type'] ?? ($item['question_additional_type'] ?? null));
                     $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;
                     $childRaw =
                         $item['answer_additional_type_with_child_question'] ??
                         ($item['answer_additional'] ?? ($item['child_answer'] ?? null));
                     if ($childRaw === null && is_array($answer)) {
                         $childRaw =
                             $answer['child_answer'] ?? ($answer['answer_additional'] ?? ($answer['answer'] ?? null));
                     }
                     $childView = null;
                     $childYN = null;
                     switch ($childTyp) {
                         case 'format_date':
                             if (!empty($childRaw)) {
                                 try {
                                     $childView = \Carbon\Carbon::parse($childRaw)->format('d/m/Y');
                                 } catch (\Exception $e) {
                                     $childView = (string) $childRaw;
                                 }
                             } else {
                                 $childView = '-';
                             }
                             break;
                         case 'yes_or_no':
                             $aliasYN2 = fn($s, $yes = 'yes', $no = 'no') => in_array(strtolower(trim((string) $s)), [
                                 '1',
                                 'true',
                                 'yes',
                                 'y',
                                 'iya',
                                 'ya',
                                 'setuju',
                             ])
                                 ? $yes
                                 : (in_array(strtolower(trim((string) $s)), [
                                     '0',
                                     'false',
                                     'no',
                                     'n',
                                     'tidak',
                                     'gak',
                                     'enggak',
                                 ])
                                     ? $no
                                     : strtolower(trim((string) $s)));
                             $childYN = is_bool($childRaw)
                                 ? ($childRaw
                                     ? 'yes'
                                     : 'no')
                                 : $aliasYN2($childRaw, 'yes', 'no');
                             break;
                         default:
                             $childView =
                                 $childRaw === '' || $childRaw === null
                                     ? '-'
                                     : (is_array($childRaw)
                                         ? json_encode($childRaw, JSON_UNESCAPED_UNICODE)
                                         : (string) $childRaw);
                             break;
                     }
                 @endphp
                 <div class="box">{{ $mainAnswer }}</div>
                 @if ($childQ)
                     <div style="margin-top:8pt;">
                         <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>
                         @if ($childTyp === 'yes_or_no')
                             @php
                                 $isYes = $childYN === 'yes';
                                 $isNo = $childYN === 'no';
                             @endphp
                             <div class="q-answers">
                                 <span class="radio-label"><span class="radio {{ $isYes ? 'is-checked' : '' }}"></span><span
                                         class="radio-text">Ya</span></span>
                                 <span class="radio-label"><span class="radio {{ $isNo ? 'is-checked' : '' }}"></span><span
                                         class="radio-text">Tidak</span></span>
                             </div>
                         @else
                             <p><strong>Jawaban:</strong> {{ $childView }}</p>
                         @endif
                     </div>
                 @endif
             @break

             @case('7')
                 <label class="radio-label"><input type="radio" disabled {{ $lowerAnswer === 'yes' ? 'checked' : '' }}>
                     Ya</label>
                 <label class="radio-label"><input type="radio" disabled {{ $lowerAnswer === 'no' ? 'checked' : '' }}>
                     Tidak</label>
                 @if (!empty($item['nested']) && is_array($item['nested']))
                     <div style="margin-left:20px;">
                         @foreach ($item['nested'] as $nested)
                             <p><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
                             <div class="box">{{ $nested['answer'] ?? '-' }}</div>
                         @endforeach
                     </div>
                 @endif
             @break

             @case('8')
                 @php
                     $ans = $answer;
                     if (is_string($ans)) {
                         $decoded = json_decode($ans, true);
                         if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                             $ans = $decoded;
                         }
                     }
                     $ans = is_array($ans) ? $ans : [];
                     $nik = $ans['nik'] ?? '-';
                     $nama = $ans['nama'] ?? '-';
                     $tempat_lahir = $ans['tempat_lahir'] ?? ($ans['tempat'] ?? '-');
                     $tanggal_lahir = $ans['tanggal_lahir'] ?? ($ans['tgl_lahir'] ?? '-');
                     $jk = $ans['jenis_kelamin'] ?? ($ans['gender'] ?? '-');
                     $gol_darah = $ans['golongan_darah'] ?? ($ans['gol_darah'] ?? '-');
                     $alamat = $ans['alamat'] ?? '-';
                     $rt = $ans['rt'] ?? '-';
                     $rw = $ans['rw'] ?? '-';
                     $kelurahan_desa = $ans['kelurahan_desa'] ?? ($ans['kelurahan'] ?? ($ans['desa'] ?? '-'));
                     $kecamatan = $ans['kecamatan'] ?? '-';
                     $agama = $ans['agama'] ?? '-';
                     $status_kawin = $ans['status_perkawinan'] ?? ($ans['status'] ?? '-');
                     $pekerjaan = $ans['pekerjaan'] ?? '-';
                     $kewarganegaraan = $ans['kewarganegaraan'] ?? ($ans['kwn'] ?? '-');
                     $berlaku_hingga = $ans['berlaku_hingga'] ?? ($ans['berlaku'] ?? '-');
                 @endphp
                 <div class="box">
                     <table>
                         <tr>
                             <td style="width:38%;">NIK</td>
                             <td>: {{ $nik }}</td>
                         </tr>
                         <tr>
                             <td>Nama</td>
                             <td>: {{ $nama }}</td>
                         </tr>
                         <tr>
                             <td>Tempat / Tanggal Lahir</td>
                             <td>: {{ $tempat_lahir }}{{ $tanggal_lahir ? ', ' . $tanggal_lahir : '' }}</td>
                         </tr>
                         <tr>
                             <td>Jenis Kelamin</td>
                             <td>: {{ $jk }}</td>
                         </tr>
                         <tr>
                             <td>Golongan Darah</td>
                             <td>: {{ $gol_darah }}</td>
                         </tr>
                         <tr>
                             <td>Alamat</td>
                             <td>: {{ $alamat }}</td>
                         </tr>
                         <tr>
                             <td>RT / RW</td>
                             <td>: {{ $rt }}/{{ $rw }}</td>
                         </tr>
                         <tr>
                             <td>Kelurahan / Desa</td>
                             <td>: {{ $kelurahan_desa }}</td>
                         </tr>
                         <tr>
                             <td>Kecamatan</td>
                             <td>: {{ $kecamatan }}</td>
                         </tr>
                         <tr>
                             <td>Agama</td>
                             <td>: {{ $agama }}</td>
                         </tr>
                         <tr>
                             <td>Status Perkawinan</td>
                             <td>: {{ $status_kawin }}</td>
                         </tr>
                         <tr>
                             <td>Pekerjaan</td>
                             <td>: {{ $pekerjaan }}</td>
                         </tr>
                         <tr>
                             <td>Kewarganegaraan</td>
                             <td>: {{ $kewarganegaraan }}</td>
                         </tr>
                         <tr>
                             <td>Berlaku Hingga</td>
                             <td>: {{ $berlaku_hingga }}</td>
                         </tr>
                     </table>
                 </div>
             @break

             @default
                 <div class="box">{{ $answer }}</div>
         @endswitch
     </div>
 @endforeach
