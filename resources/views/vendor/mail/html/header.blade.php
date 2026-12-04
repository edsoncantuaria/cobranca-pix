@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; font-size: 26px; font-weight: 800; letter-spacing: -0.5px; color: #0A1628; text-decoration: none; border-bottom: 5px solid #FFCD00; padding-bottom: 2px;">
{{ trim($slot) }}
</a>
</td>
</tr>
